<?php

namespace App\Http\Jobs;

use App\Http\Jobs\System\TenantBaseJob;
use App\Http\Traits\ZoomNotifier;
use Illuminate\Support\Facades\Log;

class TenantZoomNotifyJob extends TenantBaseJob
{
    use ZoomNotifier;

    /** Uncomment to fail immediately (no retries) */
    // public int $tries = 1;

    protected string $format;

    protected string $title;

    protected string $message;

    /** @var array<int,array{key:string,value:mixed}>|array<string,mixed> */
    protected array $fields;

    protected ?string $emoji;

    protected ?string $tenantName;

    /** New options */
    protected ?array $buttons;

    protected ?string $zoomToken;

    protected ?string $zoomUrl;

    protected ?bool $signature = false;

    public function __construct(
        string $tenant,
        string $format = 'fields',
        string $title = 'Queue Event',
        string $message = '',
        array $fields = [],
        ?string $emoji = null,
        ?string $tenantName = null,
        ?int $tenantId = null,
        ?string $schema = null,
        ?array $buttons = [],
        ?string $zoomToken = null,
        ?string $zoomUrl = null,
        ?bool $signature = null,
    ) {
        parent::__construct($tenant, $tenantId, $schema);
        $this->format = $format;
        $this->title = $title;
        $this->message = $message;
        $this->fields = $fields;
        $this->emoji = $emoji ?? '';
        $this->tenantName = $tenantName;

        $this->buttons = $buttons;
        $this->zoomToken = $zoomToken;
        $this->zoomUrl = $zoomUrl;
        $this->signature = $signature ?? false;
    }

    /**
     * Execute the job after tenant bootstrap.
     * Let exceptions bubble to base handle() so the job is marked failed/retried.
     */
    protected function run(): void
    {
        // Build context (won’t overwrite caller-provided keys)
        $uuid = $this->job?->uuid();
        $queue = $this->job?->getQueue() ?? config('queue.connections.'.config('queue.default').'.queue', 'default');
        $attempt = method_exists($this, 'attempts') ? $this->attempts() : null;
        $jobName = class_basename(static::class);

        $contextAssoc = array_filter(
            [
                // 'Job' => $jobName,
                // 'UUID' => $uuid,
                // 'Attempt' => $attempt,
                // 'Queue' => $queue,
                // 'Tenant' => $this->tenant,
                // 'Schema' => $this->schema,
                // 'TenantId' => $this->tenantId,
            ],
            fn ($v) => $v !== null && $v !== '',
        );

        $mergedFields = $this->mergeFields($contextAssoc, $this->fields);

        // Send with full options (matches your desired shape)
        $signature = $this->signature === true ? true : false;

        $result = $this->zoomNotify(
            format: $this->format,
            title: $this->title,
            message: $this->message,
            fields: $mergedFields,
            emoji: $this->emoji,
            tenantName: $this->tenantName,
            buttons: $this->buttons,
            zoomToken: $this->zoomToken,
            zoomUrl: $this->zoomUrl,
            signature: $signature, // <- now always false unless true was passed on dispatch
        );
        // === Make the job FAIL on Zoom send failure ===
        if ($result instanceof \Throwable) {
            throw $result; // handled by TenantBaseJob (release/fail)
        }
        if (! is_array($result)) {
            throw new \RuntimeException('Zoom send returned unexpected result.');
        }
        $ok = (bool) ($result['ok'] ?? false);
        $status = (int) ($result['status'] ?? 0);
        if (! $ok || $status >= 400) {
            $body = is_array($result['body'] ?? null)
              ? json_encode($result['body'], JSON_UNESCAPED_UNICODE)
              : (string) ($result['body'] ?? '');
            throw new \RuntimeException("Zoom send failed: status={$status} body={$body}");
        }

        Log::info(' TenantZoomNotifyJob sent Zoom notification', [
            'tenant' => $this->tenant,
            'title' => $this->title,
            'fields' => $mergedFields,
            'zoomToken' => $this->zoomToken,
            'zoomUrl' => $this->zoomUrl,
            'time' => now()->toDateTimeString(),
            'result' => $result,
        ]);
    }

    /**
     * Merge a context assoc array with caller-provided fields.
     * Accepts two shapes for $userFields:
     *   1) list-of-pairs: [ ['key'=>'注文番号','value'=>'#A-10293'], ... ]
     *   2) assoc:        [ 'PDFダウンロード' => 'https://...', '注文を見る' => 'https://...' ]
     * Returns a single list-of-pairs for ZoomNotifier.
     *
     * @param  array<string,mixed>  $contextAssoc
     * @param  array<int,array{key:string,value:mixed}>|array<string,mixed>  $userFields
     * @return array<int,array{key:string,value:mixed}>
     */
    protected function mergeFields(array $contextAssoc, array $userFields): array
    {
        $out = [];

        // 1) Add context first (as pairs)
        foreach ($contextAssoc as $k => $v) {
            $out[] = ['key' => (string) $k, 'value' => $v];
        }

        // 2) Normalize user fields into pairs and append
        if ($this->isListOfPairs($userFields)) {
            foreach ($userFields as $pair) {
                // guard against malformed entries
                if (is_array($pair) && array_key_exists('key', $pair) && array_key_exists('value', $pair)) {
                    $out[] = ['key' => (string) $pair['key'], 'value' => $pair['value']];
                }
            }
        } else {
            // assume associative map: label => value
            foreach ($userFields as $k => $v) {
                $out[] = ['key' => (string) $k, 'value' => $v];
            }
        }

        return $out;
    }

    /**
     * Detects if an array looks like a list of ['key'=>..., 'value'=>...] pairs.
     *
     * @param  array<mixed>  $arr
     */
    protected function isListOfPairs(array $arr): bool
    {
        // quick checks
        if ($arr === [] || array_is_list($arr) === false) {
            // empty is acceptable as "list", but non-list means assoc
            return $arr === [];
        }
        foreach ($arr as $item) {
            if (! is_array($item) || ! array_key_exists('key', $item) || ! array_key_exists('value', $item)) {
                return false;
            }
        }

        return true;
    }
}
