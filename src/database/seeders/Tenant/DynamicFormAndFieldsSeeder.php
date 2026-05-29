<?php

namespace Database\Seeders\Tenant;

use App\Http\Traits\DBTraits;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\DynamicForm;
use App\Models\Tenant\Back\DynamicFormField;
use App\Support\DynamicFormCache;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

// php artisan db:seed --class="Database\\Seeders\\Tenant\\DynamicFormAndFieldsSeeder"
class DynamicFormAndFieldsSeeder extends Seeder
{
    use DBTraits;

    public static ?string $targetTenantName = null;

    public static ?string $formsCsvPath = null;

    public static ?string $fieldsCsvPath = null;

    private int $chunkSize = 1000;

    /** maps built from CSVs (used to translate IDs to portable values) */
    private array $csvFormIdToSlug = []; // form_id(string) => base slug(string)

    private array $csvFieldIdToKey = []; // field_id(string) => key(string)

    public function run(): void
    {
        try {
            $this->changeDB('common');

            $q = Tenant::query();
            if (self::$targetTenantName) {
                $q->where('client_name', self::$targetTenantName);
            }
            $tenants = $q->get();

            $this->command?->info("[Seeder] Tenants found: {$tenants->count()}");
            if ($tenants->isEmpty()) {
                return;
            }

            $formsCsv = self::$formsCsvPath ?: base_path('database/seeders/Tenant/data/dynamic_forms.csv');
            $fieldsCsv = self::$fieldsCsvPath ?: base_path('database/seeders/Tenant/data/dynamic_form_fields.csv');

            // load raw CSVs (exactly as-is)
            $formsRowsRaw = $this->readCsv($formsCsv);
            $fieldsRowsRaw = $this->readCsv($fieldsCsv);

            $this->command?->info(
                '[Seeder] CSV loaded: '.
                  basename($formsCsv).
                  ' rows='.
                  count($formsRowsRaw).
                  ', '.
                  basename($fieldsCsv).
                  ' rows='.
                  count($fieldsRowsRaw),
            );

            // build ID→slug / ID→key maps from the raw CSVs
            $this->csvFormIdToSlug = $this->buildFormIdToSlugMap($formsRowsRaw);
            $this->csvFieldIdToKey = $this->buildFieldIdToKeyMap($fieldsRowsRaw);

            // normalize form rows (simple mapper)
            $formsRows = array_map([$this, 'mapFormRow'], $formsRowsRaw);

            // normalize field rows AND auto-fill slug/parent_key from the CSV’s ids
            $fieldsRows = array_map([$this, 'mapFieldRowWithCsvIdTranslation'], $fieldsRowsRaw);

            DB::beginTransaction();
            foreach ($tenants as $tenant) {
                // 1) Set tenant context for this loop
                DynamicFormCache::bumpForTenant($tenant->client_name);
                $this->seedTenant($tenant, $formsRows, $fieldsRows);
            }
            DB::commit();

            $this->command?->info('[Seeder] Done.');
        } catch (Exception $ex) {
            $this->command?->error('[Seeder] Exception: '.$ex->getMessage());
            logger()->error('DynamicForm seeding failed', ['exception' => $ex]);
            DB::rollBack();
        } finally {
            $this->changeDB('common');
        }
    }

    protected function seedTenant(Tenant $tenant, array $formsRows, array $fieldsRows): void
    {
        $this->command?->info("— Seeding tenant: {$tenant->client_name} (db: {$tenant->database})");
        $this->changeDB($tenant->database);
        DB::connection()->disableQueryLog();

        DB::transaction(function () use ($formsRows, $fieldsRows) {
            // 1) Insert NEW forms (with unique slug suffixing as needed)
            $this->command?->info('  [Forms] parsing rows: '.count($formsRows));
            $res = $this->insertNewForms($formsRows); // baseSlug -> newFormId, baseSlug -> newSlug
            $baseSlugToNewId = $res['slugToId'];
            $baseSlugToNewSlug = $res['slugToNewSlug'];
            $this->command?->info('  [Forms] inserted new forms: '.count($baseSlugToNewId));

            // 2) Insert fields for those NEW form ids (using base slug map)
            $this->insertFieldsUsingBaseSlugMap($fieldsRows, $baseSlugToNewId);
        }, 1);

        $this->command?->info(
            '  [Verify] forms total: '.DynamicForm::count().', fields total: '.DynamicFormField::count(),
        );
    }

    /* ================= FORMS (Always NEW) ================= */

    /**
     * Insert forms as NEW rows every time.
     * Returns:
     *  - ['slugToId' => [<baseSlug> => <newFormId>],
     *     'slugToNewSlug' => [<baseSlug> => <newUniqueSlug>]]
     */
    protected function insertNewForms(array $rows): array
    {
        $now = now();
        $slugToId = [];
        $slugToNewSlug = [];

        // Use the model but *without* global scopes for slug checking & insert
        $model = new DynamicForm;

        foreach ($rows as $r) {
            $baseSlug = trim((string) ($r['slug'] ?? ''));
            if ($baseSlug === '') {
                continue;
            }

            // find a unique slug in this tenant DB: slug, slug-2, slug-3, ...
            $unique = $baseSlug;
            $n = 2;

            // 👇 IMPORTANT: bypass global scopes so we see *all* rows,
            // including logically deleted ones that still affect the unique index
            while ($model->newQueryWithoutScopes()->where('slug', $unique)->exists()) {
                $unique = $baseSlug.'-'.$n;
                $n++;
            }

            // insert also without scopes
            $id = $model->newQueryWithoutScopes()->insertGetId([
                'name' => trim((string) ($r['name'] ?? '')),
                'slug' => $unique,
                'description' => trim((string) ($r['description'] ?? '')),
                'status' => trim((string) ($r['status'] ?? 'draft')),
                'version' => (int) ($this->toNullableInt($r['version'] ?? 1) ?? 1),
                'meta' => $this->encodeJsonNullable($this->nullIfBlankOrLiteralNull($r['meta'] ?? null)),
                'created_by' => $this->toNullableInt($r['created_by'] ?? null),
                'updated_by' => $this->toNullableInt($r['updated_by'] ?? null),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $slugToId[$baseSlug] = (int) $id;
            $slugToNewSlug[$baseSlug] = $unique;

            $this->command?->info("    [Forms] inserted: {$unique} (id={$id})");
        }

        return ['slugToId' => $slugToId, 'slugToNewSlug' => $slugToNewSlug];
    }

    /* ================= FIELDS (for NEW forms) ================= */

    /**
     * Insert fields for newly inserted forms using baseSlug->newFormId map.
     * Two-pass:
     *  1) Insert all fields with parent_field_id = NULL
     *  2) Resolve parent_field_key -> ids and update parent_field_id
     */
    protected function insertFieldsUsingBaseSlugMap(array $rows, array $baseSlugToNewId): void
    {
        $now = now();

        $prepared = [];
        $relationsKey = []; // idx => parent_field_key

        // diagnostics
        $skipped_missing_link = 0;
        $skipped_unknown_slug = 0;
        $skipped_empty_key = 0;

        foreach ($rows as $idx => $r) {
            // resolve NEW form id via base slug (which we derived from CSV ids in mapper)
            $baseSlug = trim((string) ($r['dynamic_form_slug'] ?? ''));
            if ($baseSlug === '') {
                $skipped_missing_link++;

                continue;
            }
            if (! isset($baseSlugToNewId[$baseSlug])) {
                $skipped_unknown_slug++;

                continue;
            }
            $formId = $baseSlugToNewId[$baseSlug];

            $key = trim((string) ($r['key'] ?? ''));
            if ($key === '') {
                $skipped_empty_key++;

                continue;
            }

            $row = [
                'dynamic_form_id' => $formId,
                'key' => $key,
                'label' => $this->nullableTrim($r['label'] ?? null),
                'type' => trim((string) ($r['type'] ?? 'text')),
                'required' => $this->toBool($r['required'] ?? null) ?? false,
                'order' => $this->toNullableInt($r['order'] ?? null) ?? 0,
                'placeholder' => $this->nullableTrim($r['placeholder'] ?? null),
                'help' => $this->nullableTrim($r['help'] ?? null),
                'width' => $this->nullableTrim($r['width'] ?? null),

                // JSON as strings (inserts bypass casts as well)
                'options' => $this->encodeJsonNullable($this->nullIfBlankOrLiteralNull($r['options'] ?? null)),
                'rules' => $this->encodeJsonNullable($this->nullIfBlankOrLiteralNull($r['rules'] ?? null)),
                'meta' => $this->encodeJsonNullable($this->nullIfBlankOrLiteralNull($r['meta'] ?? null)),

                'parent_field_id' => null, // set in second pass
                'role' => trim((string) ($r['role'] ?? 'input')),
                'created_at' => $now,
                'updated_at' => $now,
            ];

            // (Optional safety) If your CHECK list is already extended, you can drop this.
            $row['type'] = strtolower($row['type']);
            $allowed = [
                'text',
                'textarea',
                'number',
                'select',
                'radio',
                'checkbox',
                'date',
                'email',
                'tel',
                'url',
                'file',
                'switch',
                'section',
                'note',
            ];
            if (! in_array($row['type'], $allowed, true)) {
                $row['type'] = 'text';
            }

            $prepared[] = $row;

            $pfk = trim((string) ($r['parent_field_key'] ?? ''));
            if ($pfk !== '') {
                $relationsKey[count($prepared) - 1] = $pfk;
            }
        }

        $this->command?->info('  [Fields] prepared rows (pre-insert): '.count($prepared));
        if ($skipped_missing_link) {
            $this->command?->warn("    [Skip] missing form link (no slug): {$skipped_missing_link}");
        }
        if ($skipped_unknown_slug) {
            $this->command?->warn("    [Skip] unknown slug (not in new forms): {$skipped_unknown_slug}");
        }
        if ($skipped_empty_key) {
            $this->command?->warn("    [Skip] empty key: {$skipped_empty_key}");
        }

        if (! $prepared) {
            $this->command?->warn('  [Fields] Nothing to insert.');

            return;
        }

        // 1) INSERT (no upsert) in chunks
        $totalInserted = 0;
        foreach (array_chunk($prepared, $this->chunkSize) as $chunk) {
            DynamicFormField::query()->insert($chunk);
            $totalInserted += count($chunk);
        }
        $this->command?->info('  [Fields] inserted: '.$totalInserted);

        // 2) Build (form_id,key) => id AFTER insert
        $fkMap = [];
        $formIds = array_values(array_unique(array_column($prepared, 'dynamic_form_id')));
        foreach ($formIds as $fid) {
            DynamicFormField::query()
                ->where('dynamic_form_id', $fid)
                ->select(['id', 'key'])
                ->get()
                ->each(function ($m) use (&$fkMap, $fid) {
                    $fkMap[$fid.'|'.$m->key] = (int) $m->id;
                });
        }

        // 3) Second pass: set parent_field_id using parent_field_key
        $updates = [];
        foreach ($relationsKey as $idx => $parentKey) {
            $row = $prepared[$idx] ?? null;
            if (! $row) {
                continue;
            }
            $fid = $row['dynamic_form_id'];
            $childId = $fkMap[$fid.'|'.$row['key']] ?? null;
            $parentId = $fkMap[$fid.'|'.$parentKey] ?? null;
            if ($childId && $parentId) {
                $updates[] = ['id' => $childId, 'parent_field_id' => $parentId, 'updated_at' => now()];
            }
        }
        if ($updates) {
            $updated = 0;

            // Fast & simple: row-by-row updates (25–200 rows is fine)
            foreach ($updates as $u) {
                $updated += DB::table('dynamic_form_fields')
                    ->where('id', $u['id'])
                    ->update([
                        'parent_field_id' => $u['parent_field_id'],
                        'updated_at' => now(),
                    ]);
            }

            // If you prefer batching, you can write a CASE ... WHEN update instead.

            $this->command?->info('  [Fields] parent links updated: '.$updated);
        } else {
            $this->command?->info('  [Fields] no parent links to update.');
        }
    }

    /* ================= CSV helpers & mappers ================= */

    protected function readCsv(string $path): array
    {
        if (! file_exists($path)) {
            throw new Exception("CSV not found: {$path}");
        }
        $fh = fopen($path, 'r');
        if ($fh === false) {
            throw new Exception("Unable to open CSV: {$path}");
        }
        $rows = [];
        $header = null;
        while (($cols = fgetcsv($fh)) !== false) {
            if ($cols === [null] || $cols === false) {
                continue;
            }
            if ($header === null) {
                $header = array_map(fn ($h) => trim((string) $h), $cols);

                continue;
            }
            $row = [];
            foreach ($header as $i => $name) {
                $row[$name] = $cols[$i] ?? null;
            }
            $rows[] = $row;
        }
        fclose($fh);

        return $rows;
    }

    /** from forms CSV: prefer id→slug */
    protected function buildFormIdToSlugMap(array $formsRowsRaw): array
    {
        $map = [];
        foreach ($formsRowsRaw as $r) {
            $id = isset($r['id']) ? trim((string) $r['id']) : '';
            $slug = isset($r['slug']) ? trim((string) $r['slug']) : '';
            if ($id !== '' && $slug !== '') {
                $map[$id] = $slug;
            }
        }
        $this->command?->info('  [Map] csvFormIdToSlug entries: '.count($map));

        return $map;
    }

    /** from fields CSV: id→key (to derive parent_field_key) */
    protected function buildFieldIdToKeyMap(array $fieldsRowsRaw): array
    {
        $map = [];
        foreach ($fieldsRowsRaw as $r) {
            $id = isset($r['id']) ? trim((string) $r['id']) : '';
            $key = isset($r['key']) ? trim((string) $r['key']) : '';
            if ($id !== '' && $key !== '') {
                $map[$id] = $key;
            }
        }
        $this->command?->info('  [Map] csvFieldIdToKey entries: '.count($map));

        return $map;
    }

    /** simple form mapper */
    protected function mapFormRow(array $r): array
    {
        return [
            'name' => $r['name'] ?? null,
            'slug' => $r['slug'] ?? null,
            'description' => $r['description'] ?? null,
            'status' => $r['status'] ?? null,
            'version' => $r['version'] ?? null,
            'meta' => $r['meta'] ?? null,
            'created_by' => $r['created_by'] ?? null,
            'updated_by' => $r['updated_by'] ?? null,
        ];
    }

    /**
     * field mapper that auto-fills:
     * - dynamic_form_slug from dynamic_form_id (via csvFormIdToSlug)
     * - parent_field_key from parent_field_id (via csvFieldIdToKey)
     * さらに:
     * - 一部フィールドを強制必須にする
     * - 店着希望日 → 納品希望日 にリネーム
     * - 対象店舗リストを複数ファイルアップロードにする
     * - POPサイズの枚数フィールドの default を削除（null 相当）
     *
     * Note: we keep the slug as the **base** slug from CSV, then resolve to NEW form id later.
     */
    protected function mapFieldRowWithCsvIdTranslation(array $r): array
    {
        // ---- 1) dynamic_form_slug の解決 (CSV の id → slug) ----
        $slug = $r['dynamic_form_slug'] ?? null;
        if (! $slug || trim((string) $slug) === '') {
            $fid = isset($r['dynamic_form_id']) ? trim((string) $r['dynamic_form_id']) : '';
            if ($fid !== '' && isset($this->csvFormIdToSlug[$fid])) {
                $slug = $this->csvFormIdToSlug[$fid]; // base slug
            }
        }

        // ---- 2) parent_field_key の解決 (CSV の parent_field_id → key) ----
        $parentKey = $r['parent_field_key'] ?? null;
        if (! $parentKey || trim((string) $parentKey) === '') {
            $pid = isset($r['parent_field_id']) ? trim((string) $r['parent_field_id']) : '';
            if ($pid !== '' && isset($this->csvFieldIdToKey[$pid])) {
                $parentKey = $this->csvFieldIdToKey[$pid];
            }
        }

        $key = $r['key'] ?? null;
        $label = $r['label'] ?? null;

        // ---- 3) meta を PHP 配列として扱えるように decode ----
        $metaRaw = $r['meta'] ?? null;
        $metaArr = null;

        if ($metaRaw !== null && trim((string) $metaRaw) !== '') {
            $decoded = json_decode((string) $metaRaw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $metaArr = $decoded;
            }
        }

        // ---- 4) 必須フィールドを強制的に required = true にする ----
        $required = $r['required'] ?? null;
        $forceRequiredKeys = ['title', 'department', 'design', 'delivery', 'digital_send', 'photo_usage'];
        if ($key !== null && in_array($key, $forceRequiredKeys, true)) {
            $required = true; // toBool() が "1" → true に変換してくれる
        }

        // ---- 5) 店着希望日 → 納品希望日 にラベル変更 ----
        if ($key === 'desired_date' || $label === '店着希望日') {
            $label = '納品希望日';
        }

        // ---- 6) 対象店舗リストを複数ファイルアップロードにする ----
        if ($key === 'store_list') {
            if (! is_array($metaArr)) {
                $metaArr = [];
            }
            // 既存の accept はそのまま維持しつつ multiple を追加
            $metaArr['multiple'] = true;
        }

        // ---- 7) POPサイズ（1店舗の枚数）用の枚数フィールド default を削除 ----
        $popQtyKeys = ['qty_b4', 'qty_b5', 'qty_b5h', 'qty_b8', 'qty_b9t', 'qty_b5_star', 'qty_b8_star'];
        if ($key !== null && in_array($key, $popQtyKeys, true)) {
            if (! is_array($metaArr)) {
                $metaArr = [];
            }
            // default があれば削除して「デフォルトは null」という扱いにする
            unset($metaArr['default']);
        }

        // meta を元の $r['meta'] に戻す（encodeJsonNullable で JSON 文字列に変換される）
        $metaForReturn = $metaArr !== null ? $metaArr : $r['meta'] ?? null;

        return [
            'dynamic_form_slug' => $slug, // base slug from CSV
            'key' => $key,
            'label' => $label,
            'type' => $r['type'] ?? null,
            'required' => $required,
            'order' => $r['order'] ?? null,
            'placeholder' => $r['placeholder'] ?? null,
            'help' => $r['help'] ?? null,
            'width' => $r['width'] ?? null,
            'options' => $r['options'] ?? null,
            'rules' => $r['rules'] ?? null,
            'meta' => $metaForReturn,
            'parent_field_key' => $parentKey,
            'role' => $r['role'] ?? null,
        ];
    }

    /* ================= casting/json helpers ================= */

    protected function nullableTrim($v): ?string
    {
        if ($v === null) {
            return null;
        }
        $s = trim((string) $v);

        return $s === '' ? null : $s;
    }

    protected function nullIfBlankOrLiteralNull($v)
    {
        if ($v === null) {
            return null;
        }

        // 👇 ADD THIS BLOCK
        if (is_array($v) || is_object($v)) {
            // meta/options などで配列をそのまま encodeJsonNullable に渡したいケース
            return $v;
        }

        $s = trim((string) $v);
        if ($s === '' || strtolower($s) === 'null') {
            return null;
        }

        return $s;
    }

    protected function toNullableInt($v): ?int
    {
        $s = $this->nullIfBlankOrLiteralNull($v);
        if ($s === null) {
            return null;
        }

        return is_numeric($s) ? (int) $s : null;
    }

    protected function toBool($v): ?bool
    {
        if ($v === null || $v === '') {
            return null;
        }
        $s = strtolower(trim((string) $v));
        if (in_array($s, ['1', 'true', 'yes', 'y', 'on'], true)) {
            return true;
        }
        if (in_array($s, ['0', 'false', 'no', 'n', 'off'], true)) {
            return false;
        }

        return null;
    }

    /** ensure JSON/JSONB columns get valid JSON strings during insert */
    protected function encodeJsonNullable($v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_array($v) || is_object($v)) {
            return json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }
        $decoded = json_decode($s, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        // invalid JSON in CSV → store NULL to keep DB clean
        return null;
    }
}
