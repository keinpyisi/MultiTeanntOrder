<?php

namespace App\Console\Commands\Tenant;

use Database\Seeders\Tenant\ExpenseMonthlyDummySeeder;
use Illuminate\Console\Command;

class SeedExpenseMonthlyDummy extends Command
{
    protected $signature = 'seed:expense-dummy
    {--month= : Anchor month (YYYY-MM)}
    {--months=6 : How many months back}
    {--orders=60 : Orders per month}
    {--dry-run : Do not write to DB}
    {--force : Overwrite existing seed batch}
    {--tenant= : Target tenant name}';

    protected $description = 'Seed realistic monthly expense dummy data';

    public function handle(): int
    {
        // Pass options via static context
        ExpenseMonthlyDummySeeder::$cliOptions = [
            'month' => $this->option('month'),
            'months' => (int) $this->option('months'),
            'orders' => (int) $this->option('orders'),
            'dryRun' => (bool) $this->option('dry-run'),
            'force' => (bool) $this->option('force'),
            'tenant' => $this->option('tenant'),
        ];

        $this->call('db:seed', [
            '--class' => ExpenseMonthlyDummySeeder::class,
        ]);

        return self::SUCCESS;
    }
}
