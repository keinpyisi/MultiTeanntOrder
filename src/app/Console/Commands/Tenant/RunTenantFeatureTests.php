<?php

namespace App\Console\Commands\Tenant;

use Illuminate\Console\Command;

class RunTenantFeatureTests extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:test {path? : Path to specific test file} {--filter= : Filter tests to run}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Run PHPUnit tests (wrapper for vendor/bin/phpunit)';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting Tenant Tests...');

        // Determine PHPUnit binary path
        $binary = base_path('vendor/bin/phpunit');

        // Windows compatibility check
        // Windows compatibility check
        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            // On Windows, use the .bat file
            $binary = base_path('vendor\bin\phpunit.bat');
            if (! file_exists($binary)) {
                // Fallback to phpunit file with php prefix if bat doesn't exist
                $binary = 'php '.base_path('vendor\bin\phpunit');
            } else {
                $binary = '"'.$binary.'"';
            }
        }

        $cmd = [$binary];

        // Default path if none provided: run the newly created CategoryJsonTest
        $path = $this->argument('path') ?: 'tests/Feature/Http/Controllers/Tenant/Back/Json';

        if ($path) {
            $cmd[] = $path;
        }

        if ($filter = $this->option('filter')) {
            $cmd[] = '--filter';
            $cmd[] = $filter;
        }

        $commandStr = implode(' ', $cmd);
        $this->comment("Executing: $commandStr");

        passthru($commandStr, $exitCode);

        return $exitCode === 0 ? Command::SUCCESS : Command::FAILURE;
    }
}
