<?php

namespace App\Http\Jobs;

use App\Http\Jobs\System\TenantBaseJob;
use App\Http\Traits\SendsTeamsChat;
use Illuminate\Support\Facades\Log;

class TenantTeamsNotifyJob extends TenantBaseJob
{
    use SendsTeamsChat;

    /** Override if you want immediate hard-fail on first error */
    // public int $tries = 1;

    protected string $title;

    protected array|string|null $lines;

    protected ?array $facts;

    protected ?array $actions;

    protected ?string $webhookUrl;

    protected ?string $email;

    protected ?string $uuid;

    protected ?string $channel_id;

    public function __construct(
        string $tenant,
        string $title = 'Teams Event',
        array|string|null $lines = ['A new team webhook just started.'],
        ?string $email = null,
        ?string $uuid = null,
        ?array $facts = null,
        ?array $actions = null,
        ?string $webhookUrl = null,
        ?int $tenantId = null,
        ?string $schema = null,
        ?string $channel_id = null,
    ) {
        parent::__construct($tenant, $tenantId, $schema);
        $this->title = $title;
        $this->lines = $lines;
        $this->facts = $facts;
        $this->actions = $actions;
        $this->webhookUrl = $webhookUrl; // fallback inside trait
        $this->email = $email; // fallback inside trait
        $this->uuid = $uuid; // fallback inside trait
        $this->channel_id = $channel_id;
    }

    /**
     * Execute the job after tenant bootstrap.
     */
    protected function run(): void
    {
        // --- Base facts (dynamic, only add if not null) ---
        $contextFacts = [];

        if ($uuid = $this->job?->uuid()) {
            $contextFacts[] = ['title' => 'UUID', 'value' => $uuid];
        }

        // --- Merge user-provided facts dynamically ---
        $facts = $this->mergeFactsDynamic($contextFacts, $this->facts);

        // --- Build Adaptive Card payload dynamically ---
        $payload = $this->buildAdaptiveCardPayload(
            title: $this->title,
            lines: $this->lines ?? '',
            facts: $facts ?? [],
            actions: $this->actions ?? [],
            type: 'message',
            email: $this->email,
            uuid: $this->uuid,
            channel_id: $this->channel_id,
        );

        // --- Send to Teams ---
        $result = $this->teamsNotify(
            $payload,
            [
                'webhook' => $this->webhookUrl,
                'timeout' => 10,
            ],
            $this->email ?? '',
            $this->uuid ?? '',
            $this->tenant,
        );

        // === FAIL THE JOB WHEN TEAMS SEND FAILS ===
        if ($result instanceof \Exception) {
            // Let TenantBaseJob catch, log and release/fail according to tries
            throw $result;
        }
        if (is_array($result)) {
            // Defensive: treat non-2xx or ok=false as failure
            $ok = $result['ok'] ?? false;
            $status = (int) ($result['status'] ?? 0);
            if (! $ok || $status >= 400) {
                throw new \RuntimeException('Teams send failed: status='.$status);
            }
        } else {
            // Unexpected type; treat as failure
            throw new \RuntimeException('Teams send returned unexpected result.');
        }

        Log::info(' TenantTeamsNotifyJob Teams card sent', [
            'tenant' => $this->tenant,
            'title' => $this->title,
            'facts' => $facts,
            'actions' => $this->actions,
            'result' => is_array($result) ? $result : (string) $result,
        ]);
    }

    /**
     * Dynamically merge base and user facts (handles nulls/empty).
     * - No duplication: later titles override earlier ones.
     */
    private function mergeFactsDynamic(?array $baseFacts, ?array $userFacts): array
    {
        $baseFacts = $baseFacts ?? [];
        $userFacts = $userFacts ?? [];
        if (empty($baseFacts) && empty($userFacts)) {
            return [];
        }

        $map = [];
        foreach (array_merge($baseFacts, $userFacts) as $fact) {
            $t = (string) ($fact['title'] ?? '');
            $v = (string) ($fact['value'] ?? '');
            if ($t !== '') {
                $map[$t] = $v;
            }
        }

        $merged = [];
        foreach ($map as $t => $v) {
            $merged[] = ['title' => $t, 'value' => $v];
        }

        return $merged;
    }
}
