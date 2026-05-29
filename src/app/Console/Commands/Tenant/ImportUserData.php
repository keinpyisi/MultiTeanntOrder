<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Services\Tenant\Back\Json\UserCsvImportService;
use App\Models\Base\Tenant;
use Illuminate\Validation\ValidationException;

class ImportUserData extends AllTenant
{
    protected $signature = 'app:import-user-data '
        .self::TENANT_OPTIONS
        .' {--file= : Path to the CSV file} '
        .'{--debug : Print each CSV row and parsed input (Product Input Debug style)}';

    protected $description = 'Import user data from CSV file to ascon and fuji schemas (uses UserCsvImportService -> UserService store/update)';

    protected function handleTenant(Tenant $tenant): void
    {
        $file = $this->option('file');
        $debug = (bool) $this->option('debug');
        $isDryRun = (bool) $this->option('dry-run');

        if (! $file) {
            $this->error('Please provide the path to the CSV file as an argument.');

            return;
        }

        if (! in_array($tenant->database, ['ascon', 'fuji'])) {
            $this->info("Skipping tenant: {$tenant->database}");

            return;
        }

        $this->info("Importing users into the {$tenant->database} schema.");

        $filePath = str_starts_with($file, '/') ? $file : base_path($file);
        if (! file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return;
        }

        TenantContext::set(TenantContextKey::TENANT_NAME->value, $tenant->database);
        TenantContext::set(TenantContextKey::TENANT_ID->value, $tenant->id);

        if ($isDryRun) {
            $this->warn('[DRY-RUN / PREVIEW] No users will be created or updated.');
        }

        try {
            /** @var UserCsvImportService $service */
            $service = app(UserCsvImportService::class);
            $result = $service->run($filePath, $isDryRun);
        } catch (ValidationException $e) {
            $this->error($e->getMessage());
            foreach ($e->errors() as $field => $messages) {
                foreach ($messages as $msg) {
                    $this->error("  {$field}: {$msg}");
                }
            }

            return;
        }

        $summary = $result['summary'];
        $toCreate = $summary['to_create'] ?? 0;
        $toUpdate = $summary['to_update'] ?? 0;
        $skipped = $summary['skipped'] ?? 0;
        $errors = $result['errors'] ?? [];
        $warnings = $result['warnings'] ?? [];

        if ($isDryRun && isset($result['rows']) && $debug) {
            foreach ($result['rows'] as $r) {
                $this->line("      [PREVIEW] Row {$r['row']}: {$r['action']} — {$r['login_id']}".(isset($r['id']) ? " (ID: {$r['id']})" : ''));
            }
        }

        foreach ($warnings as $w) {
            $this->warn("  {$w}");
        }
        foreach ($errors as $rowNum => $msg) {
            $this->error("  Row {$rowNum} failed: {$msg}");
        }

        $this->info("Done for {$tenant->database}: To create={$toCreate}, To update={$toUpdate}, Skipped={$skipped}, Errors=".count($errors));
    }
}
