<?php

namespace App\Console\Commands\Tenant;

use App\Enums\Permission as PermissionEnum;
use App\Http\Traits\UtalityTraits;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\BatchLog;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Models\Tenant\Back\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class AttachDefaultCategoryUsers extends Command
{
    use UtalityTraits;

    /**
     * The name and signature of the console command.
     *
     * You can optionally pass a specific tenant identifier:
     *   php artisan tenants:attach-default-category-users --tenant=fuji
     *   php artisan tenants:attach-default-category-users --tenant=3
     */
    protected $signature = 'tenants:attach-default-category-users 
                            {--tenant= : Limit to a single tenant (id / domain / database)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = '全テナント（または指定テナント）の全メインカテゴリに対して、ADMIN / SUPPLIERユーザーをデフォルト紐付けする。';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // ─────────────────────────────────────────────
        // Resolve tenants (all or a specific one)
        // ─────────────────────────────────────────────
        $tenantOption = $this->option('tenant');

        $tenantsQuery = Tenant::query()->select(['id', 'domain', 'database']);

        if (! empty($tenantOption)) {
            $tenantsQuery->where(function ($q) use ($tenantOption) {
                $q->orWhere('id', $tenantOption)->orWhere('domain', $tenantOption)->orWhere('database', $tenantOption);
            });
        }

        $tenants = $tenantsQuery->get();

        if ($tenants->isEmpty()) {
            $this->error('対象テナントが見つかりませんでした。');

            return Command::FAILURE;
        }

        $bar = $this->output->createProgressBar($tenants->count());
        $bar->start();

        foreach ($tenants as $tenant) {
            $this->line("\n\n=======================================");
            $this->info("Processing tenant: {$tenant->database} (ID: {$tenant->id})");
            $this->line("=======================================\n");

            try {
                // テナントDBへ切り替え
                $this->configureTenant($tenant->database);

                DB::beginTransaction();

                // バッチログ作成（例：MakePermission と同じテーブル仕様）
                $log = new BatchLog;
                $log->data_id = $tenant->id;
                $log->log_type = 'TENANT_PROCESS';
                $log->message = "Attach default users to product main categories for {$tenant->database}";
                $log->target_table = 'product_main_categories';
                $log->user_id = (int) config('app.system_user_id', 1);
                $log->mark_flag = BatchLog::STATUS_UNMARKED;
                $log->del_flag = BatchLog::STATUS_ACTIVE;
                $log->save();

                // ─────────────────────────────────────
                // 1) 対象ユーザーの抽出（ADMIN / SUPPLIER）
                // ─────────────────────────────────────
                $this->info('Resolving default users (ADMIN / SUPPLIER)...');

                $allUserIds = User::query()->pluck('id')->toArray();

                $userIds = array_filter($allUserIds, function ($userId) {
                    // any_user_has_permission(User::class, $userId, [ADMIN, SUPPLIER], true)
                    return any_user_has_permission(
                        User::class,
                        $userId,
                        [PermissionEnum::ADMIN, PermissionEnum::SUPPLIER],
                        false,
                    );
                });
                $userIds = array_values($userIds);

                if (empty($userIds)) {
                    $this->warn('No ADMIN / SUPPLIER users found for this tenant. Skipping categories.');
                    DB::commit();
                    DB::purge('tenant');
                    $bar->advance();

                    continue;
                }

                $this->info('Default user IDs: ['.implode(', ', $userIds).']');

                // ─────────────────────────────────────
                // 2) 全 ProductMainCategory を取得
                // ─────────────────────────────────────
                $categories = ProductMainCategory::query()->get();
                $categoryCount = $categories->count();

                if ($categoryCount === 0) {
                    $this->warn('No ProductMainCategory records found for this tenant.');
                    DB::commit();
                    DB::purge('tenant');
                    $bar->advance();

                    continue;
                }

                $this->info("Found {$categoryCount} product main categories.");

                // ─────────────────────────────────────
                // 3) 各カテゴリに対してユーザーを紐付け
                //    (attachDefaultUsersToCategory と同じロジック)
                // ─────────────────────────────────────
                $processedCategories = 0;

                foreach ($categories as $category) {
                    $processedCategories++;

                    // UPDATE → CREATE の順で実行
                    foreach ($userIds as $userId) {
                        // まず pivot が存在する場合は updated_at を更新
                        // (*3rd 引数 touch = false にしてもOK, デフォルト true)
                        $category->users()->updateExistingPivot($userId, ['updated_at' => now()]);
                    }

                    // 次に、まだ紐付いていないユーザーを attach する
                    $category->users()->syncWithoutDetaching($userIds);
                }

                DB::commit();

                $this->info("Tenant {$tenant->database}: processed {$processedCategories} categories.");
            } catch (Throwable $e) {
                DB::rollBack();
                $this->error("Error processing tenant {$tenant->database}: ".$e->getMessage());
            } finally {
                // テナント接続をクリア
                DB::purge('tenant');
            }

            $bar->advance();
        }

        $bar->finish();
        $this->info("\n\nAll tenants processed!");

        return Command::SUCCESS;
    }
}
