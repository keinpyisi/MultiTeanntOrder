<?php

declare(strict_types=1);

namespace App\Http\Traits;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

trait BacklogIssueTrait
{
    protected function backlogEnabled(): bool
    {
        return (bool) config('services.backlog.enabled', false);
    }

    protected function backlogApiKey(): string
    {
        $key = (string) config('app.back_log_api_key', '');
        if ($key === '') {
            throw new \RuntimeException('BACKLOG_API_KEY is not set.');
        }

        return $key;
    }

    protected function backlogSpaceUrl(): string
    {
        $url = (string) config('services.backlog.space_url', env('BACKLOG_SPACE_URL', ''));
        if ($url === '') {
            throw new \RuntimeException('BACKLOG_SPACE_URL is not set.');
        }

        return rtrim($url, '/');
    }

    protected function backlogProjectId(): int
    {
        $pid = (int) config('services.backlog.project_id', (int) env('BACKLOG_PROJECT_ID', 0));
        if ($pid <= 0) {
            throw new \RuntimeException('BACKLOG_PROJECT_ID is not set.');
        }

        return $pid;
    }

    protected function backlogHttp(): PendingRequest
    {
        return Http::baseUrl($this->backlogSpaceUrl())->timeout(30)->asForm();
    }

    protected function backlogGet(string $path, array $query = []): array
    {
        $query['apiKey'] = $this->backlogApiKey();

        $res = $this->backlogHttp()->get($path, $query);

        return [$res->status(), $res->json()];
    }

    protected function backlogPost(string $path, array $data): array
    {
        // ALWAYS place apiKey in the URL
        $url = $path.'?apiKey='.urlencode($this->backlogApiKey());

        $data = $this->normalizeArrayKeys($data);
        $res = $this->backlogHttp()->post($url, $data);

        return [$res->status(), $res->json()];
    }

    protected function backlogPatch(string $path, array $data): array
    {
        $url = $path.'?apiKey='.urlencode($this->backlogApiKey());
        $data = $this->normalizeArrayKeys($data);

        $res = $this->backlogHttp()->patch($url, $data);

        return [$res->status(), $res->json()];
    }

    protected function normalizeArrayKeys(array $data): array
    {
        $multiKeys = ['categoryId', 'attachmentId', 'notifiedUserId', 'watcherId'];

        foreach ($multiKeys as $k) {
            if (array_key_exists($k, $data) && is_array($data[$k])) {
                $data[$k] = array_values($data[$k]); // keep as array
                unset($data[$k]);
            }
        }

        return $data;
    }

    // -----------------------------
    // Metadata maps (unchanged)
    // -----------------------------

    protected function issueTypeMap(): array
    {
        [$status, $json] = $this->backlogGet("/api/v2/projects/{$this->backlogProjectId()}/issueTypes");
        if ($status !== 200 || ! is_array($json)) {
            return [];
        }

        $map = [];
        foreach ($json as $t) {
            if (isset($t['name'], $t['id'])) {
                $map[(string) $t['name']] = (int) $t['id'];
            }
        }

        return $map;
    }

    protected function priorityMap(): array
    {
        [$status, $json] = $this->backlogGet('/api/v2/priorities');
        if ($status !== 200 || ! is_array($json)) {
            return [];
        }

        $map = [];
        foreach ($json as $p) {
            if (isset($p['name'], $p['id'])) {
                $map[(string) $p['name']] = (int) $p['id'];
            }
        }

        return $map;
    }

    protected function statusMap(): array
    {
        [$status, $json] = $this->backlogGet("/api/v2/projects/{$this->backlogProjectId()}/statuses");
        if ($status !== 200 || ! is_array($json)) {
            return ['map' => [], 'completeId' => null];
        }
        $map = [];
        foreach ($json as $s) {
            if (isset($s['name'], $s['id'])) {
                $map[(string) $s['name']] = (int) $s['id'];
            }
        }

        $completeId = $map['完了'] ?? ($map['Closed'] ?? ($map['Done'] ?? null));

        return ['map' => $map, 'completeId' => $completeId];
    }

    protected function categoryMapByName(): array
    {
        [$status, $json] = $this->backlogGet("/api/v2/projects/{$this->backlogProjectId()}/categories");
        if ($status !== 200 || ! is_array($json)) {
            return [];
        }

        $map = [];
        foreach ($json as $c) {
            if (isset($c['name'], $c['id'])) {
                $map[(string) $c['name']] = (int) $c['id'];
            }
        }

        return $map;
    }

    protected function ensureCategory(string $name): ?int
    {
        $name = trim($name);
        if ($name === '') {
            return null;
        }

        $map = $this->categoryMapByName();
        if (isset($map[$name])) {
            return $map[$name];
        }

        [$status, $json] = $this->backlogPost("/api/v2/projects/{$this->backlogProjectId()}/categories", [
            'name' => $name,
        ]);

        if (in_array($status, [200, 201], true) && isset($json['id'])) {
            return (int) $json['id'];
        }

        $map = $this->categoryMapByName();

        return $map[$name] ?? null;
    }

    // -----------------------------
    // Create issue
    // -----------------------------

    public function backlogCreateIssueFromRow(array $row): array
    {
        $issueTypeId = $row['issueTypeId'] ?? null;
        if (! $issueTypeId && ! empty($row['issueTypeName'])) {
            $issueTypeId = $this->issueTypeMap()[$row['issueTypeName']] ?? null;
        }
        if (! $issueTypeId) {
            throw new \InvalidArgumentException('issueTypeId/issueTypeName is missing or invalid.');
        }

        $priorityId = $row['priorityId'] ?? null;
        if (! $priorityId && ! empty($row['priorityName'])) {
            $pmap = $this->priorityMap();
            $pname = (string) $row['priorityName'];

            $priorityId = $pmap[$pname] ?? null;

            $aliases = [
                '高' => 'High',
                '中' => 'Normal',
                '低' => 'Low',
                '緊急' => 'Urgent',
                '通常' => 'Normal',
            ];
            $alt = $aliases[$pname] ?? null;
            if (! $priorityId && $alt) {
                $priorityId = $pmap[$alt] ?? null;
            }

            if (! $priorityId) {
                $available = implode(', ', array_keys($pmap));
                throw new \InvalidArgumentException(
                    "priorityId/priorityName invalid: given={$pname}, available=[{$available}]",
                );
            }
        }

        $categoryIds = [];
        foreach ($row['categoryNames'] ?? [] as $catName) {
            $id = $this->ensureCategory((string) $catName);
            if ($id) {
                $categoryIds[] = $id;
            }
        }

        [$status, $issue] = $this->backlogPost('/api/v2/issues', [
            'projectId' => $this->backlogProjectId(),
            'summary' => (string) $row['summary'],
            'description' => (string) $row['description'],
            'issueTypeId' => (int) $issueTypeId,
            'priorityId' => (int) $priorityId,
            'categoryId' => $categoryIds,
        ]);

        if (! in_array($status, [200, 201], true) || ! isset($issue['id'])) {
            Log::error('FFFFFF:', $issue);

            return ['ok' => false, 'status' => $status, 'response' => $issue];
        }

        if (! empty($row['confirmed'])) {
            $statusInfo = $this->statusMap();
            if (! empty($statusInfo['completeId'])) {
                $this->backlogPatch("/api/v2/issues/{$issue['id']}", [
                    'statusId' => (int) $statusInfo['completeId'],
                ]);
            }
        }

        return ['ok' => true, 'status' => $status, 'issue' => $issue];
    }
}
