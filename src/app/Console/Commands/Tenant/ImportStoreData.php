<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Http\Traits\AccountingMonthHelper;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\City;
use App\Models\Tenant\Back\Prefecture;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreArea;
use App\Models\Tenant\Back\StoreGroup;
use App\Models\Tenant\Back\StoreMainCategoryPrice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ImportStoreData extends AllTenant
{
    use AccountingMonthHelper;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-store-data {file?} '.self::TENANT_OPTIONS;

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Import store data from CSV file to ascon and fuji schemas';

    /**
     * Handle the tenant-specific execution.
     */
    protected function handleTenant(Tenant $tenant): void
    {
        $file = $this->argument('file');

        if (! $file) {
            $this->error('Please provide the path to the CSV file as an argument.');

            return;
        }

        if (! in_array($tenant->database, ['ascon', 'fuji'])) {
            $this->info("Skipping tenant: {$tenant->database}");

            return;
        }

        $this->info("Importing stores into the {$tenant->database} schema.");

        $conn = DB::getDefaultConnection();
        $filePath = str_starts_with($file, '/') ? $file : base_path($file);

        if (! file_exists($filePath)) {
            $this->error("File not found: {$filePath}");

            return;
        }

        try {
            DB::connection($conn)->transaction(function () use ($conn, $filePath, $tenant) {
                $handle = fopen($filePath, 'r');
                if (! $handle) {
                    throw new \Exception("Failed to open file: {$filePath}");
                }

                // Read header row
                $headerRow = fgetcsv($handle);
                if (! $headerRow) {
                    fclose($handle);
                    throw new \Exception('Empty or invalid CSV file.');
                }

                // Detect and convert encoding for the header
                mb_convert_variables('UTF-8', ['SJIS-win', 'SJIS', 'CP932', 'EUC-JP'], $headerRow);

                // Handle BOM if present in first element
                if (isset($headerRow[0]) && str_starts_with($headerRow[0], "\xEF\xBB\xBF")) {
                    $headerRow[0] = substr($headerRow[0], 3);
                }

                // Use the Store model's csvMapping to map headers
                $dummyStore = new Store;
                $mapping = $dummyStore->csvMapping;

                $headerMap = [];
                $this->info('Mapping headers...');
                foreach ($headerRow as $index => $headerName) {
                    $headerName = trim($headerName);
                    if (isset($mapping[$headerName])) {
                        $column = $mapping[$headerName]['db_column'];
                        $headerMap[$index] = $column;
                        $this->info("  [{$index}] {$headerName} => {$column}");
                    }
                }

                if (empty($headerMap)) {
                    fclose($handle);
                    throw new \Exception('No valid headers found in CSV!');
                }

                // Delete existing stores to overwrite data as requested
                // DB::connection($conn)->table('store')->delete();
                // $this->info("Deleted existing stores for {$tenant->database}");

                // Caches for relations to minimize DB queries
                $prefectures = [];
                $cities = [];
                $storeAreas = [];
                $storeGroups = [];

                $successCount = 0;
                $skipCount = 0;

                $storeCdIndex = array_search('store_cd', $headerMap);

                while (($row = fgetcsv($handle)) !== false) {
                    // Convert row encoding
                    mb_convert_variables('UTF-8', ['SJIS-win', 'SJIS', 'CP932', 'EUC-JP'], $row);

                    // Skip if store code is missing
                    if ($storeCdIndex === false || ! isset($row[$storeCdIndex]) || trim($row[$storeCdIndex]) === '') {
                        $skipCount++;

                        continue;
                    }

                    $record = [
                        'created_at' => now(),
                        'updated_at' => now(),
                        'del_flag' => false,
                        'this_month_used_amount' => 0,
                    ];

                    $relationNames = [];

                    foreach ($row as $index => $value) {
                        if (isset($headerMap[$index])) {
                            $column = $headerMap[$index];
                            $value = trim($value);

                            if (str_starts_with($column, 'item_')) {
                                $record['free_items'][$column] = $value;
                            } elseif ($column === 'latitude' || $column === 'longitude') {
                                $record[$column] = ($value !== '' && is_numeric($value)) ? (float) $value : null;
                            } elseif ($column === 'monthly_price') {
                                $record['_monthly_price_import'] = ($value !== '' && is_numeric($value)) ? (int) $value : 0;
                            } elseif ($column === 'store_delivery_price') {
                                $record[$column] = ($value !== '' && is_numeric($value)) ? (int) $value : 0;
                            } elseif ($column === 'rental_delivery_day') {
                                $record[$column] = $value !== '' ? (string) $value : null;
                            } elseif (in_array($column, ['city_name', 'prefecture_name', 'store_area_name', 'group_name'])) {
                                $relationNames[$column] = $value;
                            } else {
                                $record[$column] = $value;
                            }
                        }
                    }

                    // Resolve Prefecture
                    $prefId = null;
                    if (! empty($relationNames['prefecture_name'])) {
                        $pName = $relationNames['prefecture_name'];
                        if (! isset($prefectures[$pName])) {
                            $pref = Prefecture::on($conn)->firstOrCreate(['prefecture_name' => $pName], ['del_flag' => false]);
                            $prefectures[$pName] = $pref->prefecture_id;
                        }
                        $prefId = $prefectures[$pName];
                    }

                    if (! $prefId) {
                        $prefId = Prefecture::on($conn)->first()->prefecture_id ?? 1;
                    }
                    $record['prefecture_prefecture_id'] = $prefId;

                    // Resolve City
                    $cityId = null;
                    if (! empty($relationNames['city_name'])) {
                        $cName = $relationNames['city_name'];
                        $cacheKey = $prefId.'_'.$cName;
                        if (! isset($cities[$cacheKey])) {
                            $city = City::on($conn)->firstOrCreate([
                                'city_name' => $cName,
                                'prefecture_prefecture_id' => $prefId,
                            ], ['del_flag' => false]);
                            $cities[$cacheKey] = $city->city_id;
                        }
                        $cityId = $cities[$cacheKey];
                    }

                    if (! $cityId) {
                        $cityId = City::on($conn)->where('prefecture_prefecture_id', $prefId)->first()->city_id ?? 1;
                    }
                    $record['city_city_id'] = $cityId;

                    // Resolve Store Area
                    if (! empty($relationNames['store_area_name'])) {
                        $saName = $relationNames['store_area_name'];
                        if (! isset($storeAreas[$saName])) {
                            $sa = StoreArea::on($conn)->firstOrCreate(['store_area_name' => $saName], ['del_flag' => false]);
                            $storeAreas[$saName] = $sa->store_area_id;
                        }
                        $record['store_area_store_area_id'] = $storeAreas[$saName];
                    } else {
                        $record['store_area_store_area_id'] = StoreArea::on($conn)->first()->store_area_id ?? 1;
                    }

                    // Resolve Store Group
                    if (! empty($relationNames['group_name'])) {
                        $sgName = $relationNames['group_name'];
                        if (! isset($storeGroups[$sgName])) {
                            $sg = StoreGroup::on($conn)->firstOrCreate(['group_name' => $sgName], ['del_flag' => false]);
                            $storeGroups[$sgName] = $sg->store_group_id;
                        }
                        $record['store_group_store_group_id'] = $storeGroups[$sgName];
                    } else {
                        $record['store_group_store_group_id'] = StoreGroup::on($conn)->first()->store_group_id ?? null;
                    }

                    // Save record immediately (fine for ~500 rows, or use chunking for more)
                    $budgetImport = (int) ($record['_monthly_price_import'] ?? 0);
                    unset($record['_monthly_price_import']);
                    $store = new Store;
                    $store->setConnection($conn);
                    $store->fill($record);
                    $store->save();
                    if ($budgetImport >= 0) {
                        $mainCatIds = ProductMainCategory::on($conn)->orderBy('id')->pluck('id');
                        $cutOffDay = $this->getDashboardCutOffDay($tenant->database);
                        $ym = $this->resolveAccountingMonth(now(), $cutOffDay);
                        foreach ($mainCatIds as $mainCatId) {
                            StoreMainCategoryPrice::on($conn)->create([
                                'store_store_id' => $store->store_id,
                                'product_main_category_id' => $mainCatId,
                                'year_month' => $ym,
                                'price' => $budgetImport,
                                'used_monthly_price' => 0,
                            ]);
                        }
                    }
                    $successCount++;
                }

                fclose($handle);
                $this->info("Successfully imported stores for {$tenant->database} (Skipped {$skipCount} invalid rows)");
            });

        } catch (Throwable $e) {
            $this->error("Failed to import for tenant {$tenant->database}: {$e->getMessage()}");
            Log::error("Store import failed for {$tenant->database}: ".$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);
        }

    }
}
