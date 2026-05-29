<?php

namespace App\Http\Traits;

use App\Enums\DISK;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

trait SendsTeamsChat
{
    /**
     * Send a Teams message to a Power Automate (manual trigger) webhook.
     *
     * @param  array|string  $message  String => will be wrapped into a minimal Adaptive Card
     * @param  array  $options  ['type' => 'message', 'webhook' => string, 'timeout' => int, 'headers' => []]
     * @return array|null|Exception ['ok' => bool, 'status' => int, 'body' => mixed] or null on hard failure
     */
    protected function teamsNotify(
        array|string $message,
        array $options,
        string $email,
        string $uuid,
        string $tenant,
    ) {
        $url = $options['webhook'] ?? '';
        $tenantSettingPath = $tenant.'/settings';
        $data = $this->getJson('teams_automate.json', $tenantSettingPath, DISK::SETTING->value);
        $url = '';
        if (isset($data['teams_webhook_url']) && ! empty($data['teams_webhook_url'])) {
            $url = $data['teams_webhook_url'];
        }
        $timeout = (int) ($options['timeout'] ?? 10);
        $type = (string) ($options['type'] ?? 'message');

        if (empty($url)) {
            Log::error('Teams webhook missing (services.teams.webhook_url)');
            throw new Exception('Teams webhook missing (services.teams.webhook_url)');
        }

        // Build payload from string or accept prebuilt array
        $payload = is_string($message) ? $this->buildSimpleCardPayload($message, $type, $email, $uuid) : $message;

        // Validate against the provided schema
        $validator = Validator::make($payload, [
            'type' => ['required', 'string'],
            'attachments' => ['required', 'array', 'min:1'],
            'attachments.*.contentType' => ['required', 'string'],
            'attachments.*.contentUrl' => [], // can be null/any
            'attachments.*.content' => ['required', 'array'],
            'attachments.*.content.$schema' => ['nullable', 'string'],
            'attachments.*.content.type' => ['required', 'string'],
            'attachments.*.content.version' => ['required', 'string'],
            'attachments.*.content.body' => ['required', 'array'],
        ]);

        if ($validator->fails()) {
            Log::warning('Teams payload validation failed', [
                'errors' => $validator->errors()->toArray(),
                'payload' => $payload,
            ]);
            throw new Exception($validator->errors());
        }

        try {
            $response = Http::retry(3, 300, throw: false) // 3 tries, 300ms backoff
                ->timeout($timeout)
                ->withHeaders(
                    array_merge(
                        [
                            // Power Automate manual trigger expects JSON; no extra auth header needed (sig is in URL)
                            'Content-Type' => 'application/json',
                        ],
                        $options['headers'] ?? [],
                    ),
                )
                ->asJson()
                ->post($url, $payload);

            $ok = $response->successful();

            if (! $ok) {
                Log::warning('Teams webhook responded with non-2xx', [
                    'status' => $response->status(),
                    'body' => $this->safeJson($response->json()) ?? $response->body(),
                ]);
                throw new Exception($response->status());
            }

            return [
                'ok' => $ok,
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
                'webhook' => $url,
            ];
        } catch (Exception $e) {
            Log::error('Teams webhook request failed', [
                'error' => $e->getMessage(),
                'payload' => $payload,
            ]);

            return $e;
        }
    }

    /**
     * Quick helper: wrap a plain string into a minimal Adaptive Card payload.
     */
    protected function buildSimpleCardPayload(
        string $text,
        string $type = 'message',
        string $email = '',
        string $uuid = '',
    ): array {
        return [
            'type' => $type,
            'attachments' => [
                [
                    'contentType' => 'application/vnd.microsoft.card.adaptive',
                    'contentUrl' => null,
                    'content' => [
                        '$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
                        'type' => 'AdaptiveCard',
                        'version' => '1.5',
                        'body' => [
                            [
                                'type' => 'TextBlock',
                                'size' => 'Medium',
                                'weight' => 'Bolder',
                                'text' => 'Notification',
                            ],
                            [
                                'type' => 'TextBlock',
                                'wrap' => true,
                                'text' => $text,
                            ],
                        ],
                        'email' => $email,
                        'uuid' => $uuid,
                    ],
                ],
            ],
        ];
    }

    /**
     * Build a richer Adaptive Card (title, body lines, optional facts/actions).
     *
     * @param  string|array  $lines  string or array of strings for body
     * @param  array  $facts  [['title' => 'Status', 'value' => 'processing'], ...]
     * @param  array  $actions  [['type'=>'Action.OpenUrl','title'=>'Open','url'=>'https://...']]
     * @param  string  $type  top-level type (default 'message')
     */
    protected function buildAdaptiveCardPayload(
        string $title,
        string|array $lines = '',
        array $facts = [],
        array $actions = [],
        string $type = 'message',
        string $email = '',
        string $uuid = '',
        string $channel_id = '',
    ): array {
        $bodyBlocks = [
            [
                'type' => 'TextBlock',
                'size' => 'Medium',
                'weight' => 'Bolder',
                'text' => $title,
            ],
        ];

        if ($lines !== '') {
            $lines = is_array($lines) ? $lines : [$lines];
            foreach ($lines as $line) {
                $bodyBlocks[] = [
                    'type' => 'TextBlock',
                    'wrap' => true,
                    'text' => (string) $line,
                ];
            }
        }

        if (! empty($facts)) {
            $bodyBlocks[] = [
                'type' => 'FactSet',
                'facts' => array_map(
                    fn ($f) => [
                        'title' => (string) ($f['title'] ?? ''),
                        'value' => (string) ($f['value'] ?? ''),
                    ],
                    $facts,
                ),
            ];
        }

        $content = [
            '$schema' => 'http://adaptivecards.io/schemas/adaptive-card.json',
            'type' => 'AdaptiveCard',
            'version' => '1.5',
            'body' => $bodyBlocks,
            'email' => $email,
            'uuid' => $uuid,
            'channel_id' => $channel_id,
        ];

        if (! empty($actions)) {
            $content['actions'] = $actions;
        }

        return [
            'type' => $type,
            'attachments' => [
                [
                    'contentType' => 'application/vnd.microsoft.card.adaptive',
                    'contentUrl' => null,
                    'content' => $content,
                ],
            ],
        ];
    }

    /**
     * Convenience: null-safe JSON cast for logging.
     */
    private function safeJson($data)
    {
        try {
            return is_array($data) ? $data : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
