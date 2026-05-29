<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Enums\DISK;
use App\Http\Repositories\Tenant\Back\Json\StoreRepository;
use App\Models\Base\Tenant;
use Illuminate\Http\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Throwable;

class ImportStoreMainCategoryBudgetExcel extends AllTenant
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-store-main-category-budget-excel {file?} '.self::TENANT_OPTIONS;

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import store_main_category_prices (budget) from the 各店予算 Excel file';

    /**
     * Handle the tenant-specific execution.
     */
    protected function handleTenant(Tenant $tenant): void
    {
        $file = $this->argument('file');
        if (! $file) {
            $this->error('Please provide the path to the XLSX file as an argument.');

            return;
        }

        $filePath = str_starts_with((string) $file, '/') || preg_match('/^[A-Za-z]:\\\\/', (string) $file)
            ? (string) $file
            : base_path((string) $file);

        if (! file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return;
        }

        $this->info("Importing budgets into tenant: {$tenant->database}");

        $disk = DISK::BACKEND->value;
        $destDir = 'imports/store_main_category_budget';
        $destName = 'store_main_category_budget_'.now()->format('Ymd_His').'.xlsx';
        $destPath = $destDir.'/'.$destName; // path relative to tenant disk

        try {
            if (! (bool) $this->option('dry-run')) {
                // Copy local file into tenant disk so the repository can read it via Storage::disk('tenant')->path()
                Storage::disk($disk)->putFileAs($destDir, new File($filePath), $destName);
            } else {
                $this->info("[DRY-RUN] Would upload to {$disk}:{$destPath}");
            }

            if ((bool) $this->option('dry-run')) {
                $this->info('[DRY-RUN] Would import budgets (upsert price) from uploaded XLSX.');

                return;
            }

            /** @var StoreRepository $repo */
            $repo = app(StoreRepository::class);
            $result = $repo->importStoreMainCategoryBudgetExcel($destPath);

            $summary = $result['summary'] ?? [];
            $this->info('Import summary: '.json_encode($summary, JSON_UNESCAPED_UNICODE));
        } catch (ValidationException $ve) {
            $this->error('Validation failed.');
            foreach ($ve->errors() as $row => $messages) {
                $this->error("Row {$row}: ".json_encode($messages, JSON_UNESCAPED_UNICODE));
            }
        } catch (Throwable $e) {
            $this->error("Failed to import for tenant {$tenant->database}: {$e->getMessage()}");
        }
    }
}
