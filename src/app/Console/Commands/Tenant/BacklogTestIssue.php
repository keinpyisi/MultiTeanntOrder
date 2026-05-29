<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Http\Traits\BacklogIssueTrait;
use App\Models\Base\Tenant;
use Illuminate\Support\Facades\Log;
use Throwable;

class BacklogTestIssue extends AllTenant
{
    use BacklogIssueTrait;

    protected $signature =
        'backlog:test-issue '.
        self::TENANT_OPTIONS.
        '
    {--tenant= : tenant_name override (can be empty)}
    {--summary= : optional summary override}
    {--category=* : category names (repeatable)}';

    protected $description = 'Create a test Backlog issue with tenant_name 「...」 (empty allowed).';

    protected function handleTenant(Tenant $tenant): void
    {
        // If --tenant is provided (even empty ""), use it; otherwise use tenant database
        $tenantOpt = $this->option('tenant');
        $tenantName = $tenantOpt !== null ? trim((string) $tenantOpt) : trim((string) ($tenant->database ?? ''));

        $categories = (array) ($this->option('category') ?? []);
        $categories = array_values(array_filter(array_map('trim', $categories), fn ($v) => $v !== ''));

        $issueTypeName = (string) config('services.backlog.issue_type', 'バグ');
        $priorityName = '高'; // High pls

        $summary = (string) ($this->option('summary') ?: "Backlog TEST / tenant_name 「{$tenantName}」");

        $description = implode("\n", [
            'This is a test issue created by artisan command.',
            "tenant_name: 「{$tenantName}」",
            "Tenant DB: {$tenant->database}",
            'Time: '.now()->toDateTimeString(),
            '',
            'If you see this issue, Backlog API settings are OK.',
        ]);

        try {
            $result = $this->backlogCreateIssueFromRow([
                'summary' => $summary,
                'description' => $description,
                'issueTypeName' => $issueTypeName,
                'priorityName' => $priorityName,
                'categoryNames' => $categories,
                'confirmed' => false,
            ]);

            if (! ($result['ok'] ?? false)) {
                $this->error("Failed to create Backlog issue for tenant {$tenant->database}");
                $this->line(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));

                return;
            }

            $issue = $result['issue'] ?? [];
            $this->info("Created Backlog issue for tenant {$tenant->database}");
            $this->line('Issue ID: '.($issue['id'] ?? ''));
            $this->line('Issue Key: '.($issue['issueKey'] ?? ''));
        } catch (Throwable $e) {
            Log::error('BacklogTestIssue failed', [
                'tenant' => $tenant->database,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->error("BacklogTestIssue failed for tenant {$tenant->database}: {$e->getMessage()}");
        }
    }
}
