<?php

// app/Http/Traits/ZoomNotifier.php

namespace App\Http\Traits;

use App\Enums\DISK;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

trait ZoomNotifier
{
    use SecureToken;
    use UtalityTraits;

    /**
     * Unified entrypoint.
     *
     * @param  string  $format  'message'|'fields'|'full'|'img'  (aliases: 'message' -> full, 'list' -> fields)
     * @param  string  $message  For 'message' it's body text; for 'img' it's local path or URL
     * @param  array  $fields  Assoc OR [['key'=>'K','value'=>'V'], ...]
     * @param  string|null  $zoomToken  Token-mode verification token (encrypted in DB)
     * @param  string|null  $zoomUrl  Incoming Webhook endpoint
     * @param  bool  $signature  true = signature(HMAC) mode; false = token mode
     * @param  array  $buttons  [['text'=>'Open','url'=>'https://...','style'=>'primary|default|danger'], ...]
     */
    protected function zoomNotify(
        string $format = 'fields',
        string $title = '通知',
        string $message = '',
        array $fields = [],
        string $emoji = '',
        ?string $tenantName = null,
        ?string $zoomToken = null,
        ?string $zoomUrl = null,
        ?int $timeoutSec = null,
        $signature = false,
        array $buttons = [],
    ): ?array {
        $title = env('APP_NAME', '通知');
        $timeout = (int) ($timeoutSec ?? config('services.zoom.timeout', 10));
        $tenant = $tenantName ?: $this->zoomTenantName() ?? 'N/A';
        $useSig = (bool) $signature;

        // Settings
        $tenantSettingPath = $tenant.'/settings';
        $data = $this->getJson('zooms.json', $tenantSettingPath, DISK::SETTING->value) ?? [];

        $endpoint = $zoomUrl ?? ($data['zoom_webhook_url'] ?? '');
        if (! is_string($endpoint) || trim($endpoint) === '') {
            return ['ok' => false, 'status' => 0, 'body' => 'Zoom endpoint (webhook URL) is empty'];
        }

        // Detect classic Incoming Webhook (no rich cards/actions)
        $endpointHost = parse_url($endpoint, PHP_URL_HOST) ?: '';
        $incomingWebhookOnly = (bool) preg_match('~\bintegrations\.zoom\.us\b~i', $endpointHost);

        // Decrypt provided token/secret (DB stores encrypted)
        $secretOrToken = $this->decryptPayload($zoomToken ?? '') ?? $this->decryptPayload($data['zoom_secret'] ?? '');
        $secretOrToken = is_string($secretOrToken) ? trim($secretOrToken) : '';

        // ---------- helpers ----------
        $isValidUrl = fn ($u) => is_string($u) && filter_var($u, FILTER_VALIDATE_URL);

        // `[['key'=>'K','value'=>'V'], ...]` → ['K' => 'V', ...]
        $itemsToAssoc = function (array $items): array {
            $out = [];
            foreach ($items as $it) {
                if (! is_array($it)) {
                    continue;
                }
                $k = array_key_exists('key', $it) ? (string) $it['key'] : null;
                if ($k === null || $k === '') {
                    continue;
                }
                $v = $it['value'] ?? '';
                $out[$k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
            }

            return $out;
        };

        // Normalize to "flat assoc" for format=fields.
        // Accepts assoc, items-list, or nested arrays.
        // Normalize to "flat assoc" for format=fields.
        // Accepts assoc, items-list, *or a mix of both* (your case).
        $normalizeFlatFields = function (array $input) {
            $out = [];

            $hasItems = false;
            foreach ($input as $k => $v) {
                if (is_array($v) && array_key_exists('key', $v)) {
                    $hasItems = true;
                    break;
                }
            }

            $hasStringKeys = false;
            foreach (array_keys($input) as $k) {
                if (is_string($k)) {
                    $hasStringKeys = true;
                    break;
                }
            }

            if ($hasItems || $hasStringKeys) {
                // Merge both shapes
                foreach ($input as $k => $v) {
                    // items-style element
                    if (is_array($v) && array_key_exists('key', $v)) {
                        $ik = (string) ($v['key'] ?? '');
                        if ($ik !== '') {
                            $iv = $v['value'] ?? '';
                            $out[$ik] = is_scalar($iv) ? (string) $iv : json_encode($iv, JSON_UNESCAPED_UNICODE);
                        }

                        continue;
                    }
                    // assoc-style element
                    if (is_string($k)) {
                        $out[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
                    }
                    // other shapes are ignored
                }

                return $out;
            }

            // Fallback: nested list → normalize + flatten
            if (function_exists('isAssoc') && ! $this->isAssoc($input)) {
                $flat = $this->toFlatAssoc($this->normalizeFields($input));
                foreach ($flat as $k => $v) {
                    $out[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
                }

                return $out;
            }

            // Already assoc (no items)
            foreach ($input as $k => $v) {
                $out[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
            }

            return $out;
        };

        // For rich card (format=full): convert fields to Zoom "items"
        $toFieldItems = function (array $input) use ($normalizeFlatFields): array {
            if (! empty($input) && isset($input[0]) && is_array($input[0]) && array_key_exists('key', $input[0])) {
                return array_values(
                    array_map(function ($it) {
                        $k = (string) ($it['key'] ?? '');
                        $v = $it['value'] ?? '';

                        return ['key' => $k, 'value' => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE)];
                    }, $input),
                );
            }
            $assoc = $normalizeFlatFields($input);
            $items = [];
            foreach ($assoc as $k => $v) {
                $items[] = ['key' => (string) $k, 'value' => (string) $v];
            }

            return $items;
        };

        // Buttons → Zoom actions
        $toActionItems = function (array $btns) use ($isValidUrl): array {
            $items = [];
            foreach ($btns as $i => $b) {
                $text = trim((string) ($b['text'] ?? 'Open'));
                $url = (string) ($b['url'] ?? '');
                $style = (string) ($b['style'] ?? 'primary'); // primary|default|danger
                if ($text === '' || ! $isValidUrl($url)) {
                    continue;
                }
                $items[] = [
                    'text' => $text,
                    'value' => "btn_{$i}",
                    'style' => in_array($style, ['primary', 'default', 'danger'], true) ? $style : 'primary',
                    'action' => 'openUrl',
                    'url' => $url,
                ];
            }

            return $items;
        };

        // Top fields (meta)
        $baseAssoc = [
            'システム名' => $title,
            'メッセージ' => $message,
            '日時' => now()->toDateTimeString(),
        ];

        // Map aliases
        $fmt = strtolower($format);
        if ($fmt === 'list') {
            $fmt = 'fields';
        }
        if ($fmt === 'message') {
            $fmt = 'full';
        } // treat message as full

        // Buttons imply rich card, unless Incoming Webhook
        $actionItems = $toActionItems($buttons);
        $hasActions = count($actionItems) > 0;
        $wantFull = ! $incomingWebhookOnly && ($hasActions || $fmt === 'full');

        // Sender with fallbacks
        $sendZoomJson = function (
            string $endpointUrl,
            string $fmtName,
            array|string $payload,
            bool $useSigFlag,
            string $secretOrTok,
            int $timeoutVal,
            ?int $ts = null,
            bool $forceBearer = false,
        ) {
            $qsSep = str_contains($endpointUrl, '?') ? '&' : '?';
            $url = "{$endpointUrl}{$qsSep}format={$fmtName}";
            $headers = ['Content-Type' => 'application/json'];

            try {
                if ($useSigFlag) {
                    $ts = $ts ?? (int) floor(microtime(true) * 1000);
                    $url .= "&timestamp={$ts}";
                    if ($secretOrTok === '') {
                        return [
                            'ok' => false,
                            'status' => 0,
                            'body' => 'Signature mode requires non-empty secret',
                            '_debug' => ['stage' => 'precheck'],
                        ];
                    }
                    $jsonStr = is_array($payload)
                      ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                      : (string) $payload;
                    $sig = $this->zSig($ts, $fmtName, $jsonStr, $secretOrTok);
                    $headers['Authorization'] = $sig;

                    $res = Http::withHeaders($headers)
                        ->timeout($timeoutVal)
                        ->retry(3, 200)
                        ->withBody($jsonStr, 'application/json')
                        ->post($url);
                } else {
                    if ($secretOrTok === '') {
                        return [
                            'ok' => false,
                            'status' => 0,
                            'body' => 'Token mode requires non-empty verification token',
                            '_debug' => ['stage' => 'precheck'],
                        ];
                    }
                    $headers['Authorization'] = $forceBearer ? 'Bearer '.$secretOrTok : $secretOrTok;
                    $res = Http::withHeaders($headers)->timeout($timeoutVal)->retry(3, 200)->post($url, $payload);
                }

                $body = null;
                try {
                    $body = $res->json();
                } catch (\Throwable $__) {
                    $body = $res->body();
                }

                return [
                    'ok' => $res->successful(),
                    'status' => $res->status(),
                    'body' => $body,
                    '_debug' => [
                        'url' => $url,
                        'fmt' => $fmtName,
                        'auth' => $useSigFlag ? 'signature' : ($forceBearer ? 'Bearer' : 'raw'),
                    ],
                ];
            } catch (RequestException $e) {
                $r = $e->response;
                $b = $r ? $r->json() ?? $r->body() : $e->getMessage();

                return [
                    'ok' => false,
                    'status' => $r?->status() ?? 0,
                    'body' => $b,
                    '_debug' => ['exception' => true, 'fmt' => $fmtName],
                ];
            }
        };

        // ───────────────────────────────── IMG ─────────────────────────────────
        if ($fmt === 'img') {
            if (! $useSig) {
                // Token mode: simple link payload via fields
                $payload = ['Title' => "{$emoji} ".($title !== '' ? $title : 'Image'), 'Image' => (string) $message];

                // try raw first, then Bearer on 400
                $a1 = $sendZoomJson($endpoint, 'fields', $payload, false, $secretOrToken, $timeout);
                if (! $a1['ok'] && $a1['status'] === 400) {
                    $a2 = $sendZoomJson($endpoint, 'fields', $payload, false, $secretOrToken, $timeout, null, true);

                    return $a2 + ['_trail' => [$a1, $a2]];
                }

                return $a1 + ['_trail' => [$a1]];
            }

            // Signature mode: init → upload → img
            // Accept: $message (URL/local), or $fields['_files'] array, or $fields['_fileIds'] to skip upload.
            $inputs = [];
            if (! empty($fields['_fileIds']) && is_array($fields['_fileIds'])) {
                $fileIds = array_values($fields['_fileIds']); // provided (skip upload)
            } else {
                if (! empty($fields['_files']) && is_array($fields['_files'])) {
                    $inputs = $fields['_files'];
                } elseif (is_string($message) && $message !== '') {
                    $inputs = [$message];
                } else {
                    throw new \InvalidArgumentException(
                        'img requires $message(URL/path) or $fields["_files"] or $fields["_fileIds"].',
                    );
                }

                // 1) upload init (signed, empty body)
                $initRes = $this->zSignedRequest($endpoint, 'upload', [], (string) $secretOrToken, $timeout);
                if (! $initRes->successful()) {
                    return ['ok' => false, 'status' => $initRes->status(), 'body' => $initRes->body()];
                }

                $uploadLink = $initRes->header('UploadLink') ?? ($initRes->json('uploadLink') ?? null);
                $uploadToken = $initRes->header('UploadToken') ?? ($initRes->json('uploadToken') ?? null);
                $userId = $initRes->header('UploadUserId') ?? ($initRes->json('userId') ?? null);
                if (! $uploadLink || ! $uploadToken || ! $userId) {
                    return ['ok' => false, 'status' => 500, 'body' => 'Upload init missing link/token/userId'];
                }

                // 2) resolve each input and upload
                $fileIds = [];
                $temps = [];
                try {
                    foreach ($inputs as $in) {
                        if (is_file($in)) {
                            $local = $in;
                            $temp = null;
                        } elseif (preg_match('~^https?://~i', $in)) {
                            // download to temp
                            $ext = pathinfo(parse_url($in, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'bin';
                            $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'zoom_img_'.uniqid('', true).'.'.$ext;
                            $bin = Http::timeout(20)->retry(2, 200)->get($in)->body();
                            if ($bin === '' || $bin === null) {
                                return ['ok' => false, 'status' => 500, 'body' => 'Image download empty body'];
                            }
                            file_put_contents($tmp, $bin);
                            $local = $tmp;
                            $temp = $tmp;
                        } else {
                            return ['ok' => false, 'status' => 422, 'body' => "img input is neither file nor URL: {$in}"];
                        }
                        if ($temp) {
                            $temps[] = $temp;
                        }

                        // upload file
                        $up = Http::withHeaders([
                            'Authorization' => "Bearer {$uploadToken}",
                            'X-Zoom-UserId' => $userId,
                        ])
                            ->timeout($timeout)
                            ->retry(3, 300)
                            ->attach('file', fopen($local, 'r'), basename($local))
                            ->post($uploadLink);

                        if (! $up->successful()) {
                            return ['ok' => false, 'status' => $up->status(), 'body' => $up->body()];
                        }
                        $j = $up->json() ?? [];
                        $fid = $j['fileId'] ?? ($j['file_id'] ?? $up->header('Zoom-File-ID'));
                        if (! $fid) {
                            return ['ok' => false, 'status' => 500, 'body' => 'Upload OK but fileId missing'];
                        }
                        $fileIds[] = $fid;
                    }
                } finally {
                    foreach ($temps as $tmp) {
                        @unlink($tmp);
                    }
                }
            }

            // 3) send img (signed): payload is array of {text, img[]}
            $text = $title !== '' ? $title : 'Image';
            $payload = [['text' => (string) $text, 'img' => array_values($fileIds)]];
            $res = $this->zSignedRequest($endpoint, 'img', $payload, (string) $secretOrToken, $timeout);

            $json = null;
            try {
                $json = $res->json();
            } catch (\Throwable $__) {
            }

            return ['ok' => $res->successful(), 'status' => $res->status(), 'body' => $json ?? $res->body()];
        }

        // ─────────────────────────────── FULL (rich) ───────────────────────────────
        if ($wantFull) {
            $fieldItems = $toFieldItems(array_merge($baseAssoc, $fields));
            $bodyBlocks = [];
            if ($message !== '') {
                $bodyBlocks[] = ['type' => 'message', 'text' => (string) $message];
            }
            if (! empty($fieldItems)) {
                $bodyBlocks[] = ['type' => 'fields', 'items' => $fieldItems];
            }
            if ($hasActions) {
                $bodyBlocks[] = ['type' => 'actions', 'items' => $actionItems];
            }

            $payloadFull = [
                'content' => [
                    'head' => ['text' => "{$emoji} ".($title !== '' ? $title : '通知')],
                    'body' => $bodyBlocks,
                ],
            ];

            $a1 = $sendZoomJson($endpoint, 'full', $payloadFull, $useSig, $secretOrToken, $timeout);
            $a2 = null;
            if (! $a1['ok'] && $a1['status'] === 400 && ! $useSig) {
                $a2 = $sendZoomJson($endpoint, 'full', $payloadFull, false, $secretOrToken, $timeout, null, true);
            }

            $a3 = null;
            $last = $a2 ?? $a1;
            if (! $last['ok'] && $last['status'] === 400 && $hasActions) {
                $payloadNoActions = $payloadFull;
                $payloadNoActions['content']['body'] = array_values(
                    array_filter($payloadNoActions['content']['body'], fn ($b) => ($b['type'] ?? '') !== 'actions'),
                );
                $a3 = $sendZoomJson($endpoint, 'full', $payloadNoActions, $useSig, $secretOrToken, $timeout);
                $last = $a3;
            }

            if (! $last['ok'] && $last['status'] === 400) {
                // degrade to fields (flat)
                $flat = $normalizeFlatFields(array_merge($baseAssoc, $fields));
                $a4 = $sendZoomJson($endpoint, 'fields', $flat, $useSig, $secretOrToken, $timeout);
                if (! $a4['ok'] && $a4['status'] === 400 && ! $useSig) {
                    $a5 = $sendZoomJson($endpoint, 'fields', $flat, false, $secretOrToken, $timeout, null, true);

                    return $a5 + ['_trail' => array_values(array_filter([$a1, $a2, $a3, $a4, $a5]))];
                }

                return $a4 + ['_trail' => array_values(array_filter([$a1, $a2, $a3, $a4]))];
            }

            return $last + ['_trail' => array_values(array_filter([$a1, $a2, $a3]))];
        }

        // ─────────────────────────────── FIELDS (flat) ───────────────────────────────
        // If Incoming Webhook & we have buttons, add them as labeled link fields
        if ($incomingWebhookOnly && $hasActions) {
            foreach ($buttons as $i => $b) {
                $t = trim((string) ($b['text'] ?? 'Link '.($i + 1)));
                $u = (string) ($b['url'] ?? '');
                if ($t !== '' && $isValidUrl($u) && ! array_key_exists($t, $fields)) {
                    $fields[$t] = $u; // Zoom auto-linkifies
                }
            }
        }

        // Normalize items-list → assoc (no numeric keys / JSON blobs)
        $flatAssoc = $normalizeFlatFields(array_merge($baseAssoc, $fields));

        $a1 = $sendZoomJson($endpoint, 'fields', $flatAssoc, $useSig, $secretOrToken, $timeout);
        if (! $a1['ok'] && $a1['status'] === 400 && ! $useSig) {
            $a2 = $sendZoomJson($endpoint, 'fields', $flatAssoc, false, $secretOrToken, $timeout, null, true);

            return $a2 + ['_trail' => [$a1, $a2]];
        }

        return $a1 + ['_trail' => [$a1]];
    }

    private function sendZoomJson(
        string $endpointUrl,
        string $format,
        array|string $payload, // array for JSON, string when you pre-encoded
        bool $useSig,
        string $secretOrToken,
        int $timeout,
        ?int $ts = null,
        bool $forceBearer = false,
    ) {
        $qsSep = str_contains($endpointUrl, '?') ? '&' : '?';
        $url = "{$endpointUrl}{$qsSep}format={$format}";

        $headers = ['Content-Type' => 'application/json'];

        if ($useSig) {
            $ts = $ts ?? (int) floor(microtime(true) * 1000);
            $url .= "&timestamp={$ts}";
            if ($secretOrToken === '') {
                return ['ok' => false, 'status' => 0, 'body' => 'Signature mode requires non-empty secret'];
            }
            $jsonStr = is_array($payload)
              ? json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
              : (string) $payload;
            $sig = $this->zSig($ts, $format, $jsonStr, $secretOrToken);
            $headers['Authorization'] = $sig;

            $res = Http::withHeaders($headers)
                ->timeout($timeout)
                ->retry(3, 200)
                ->withBody($jsonStr, 'application/json')
                ->post($url);
        } else {
            if ($secretOrToken === '') {
                return ['ok' => false, 'status' => 0, 'body' => 'Token mode requires non-empty verification token'];
            }
            $headers['Authorization'] = $forceBearer ? 'Bearer '.$secretOrToken : $secretOrToken;
            $res = Http::withHeaders($headers)->timeout($timeout)->retry(3, 200)->post($url, $payload);
        }

        $body = null;
        try {
            $body = $res->json();
        } catch (\Throwable $__) {
            $body = $res->body();
        }

        return [
            'ok' => $res->successful(),
            'status' => $res->status(),
            'body' => $body,
            '_debug' => [
                'url' => $url,
                'format' => $format,
                'useSig' => $useSig,
                'authHeaderStyle' => $useSig ? 'signature' : ($forceBearer ? 'Bearer' : 'raw'),
            ],
        ];
    }

    private function assertOk(Response $res, string $ctx = 'Zoom request'): void
    {
        if (! $res->successful()) {
            throw new \RuntimeException(sprintf('%s failed (%d): %s', $ctx, $res->status(), $res->body() ?? '<empty>'));
        }
    }

    /* ---------------- Token flow (legacy) ---------------- */

    protected function sendZoomText(string $text, string $token, string $endpoint, int $timeout): ?array
    {
        return $this->postToZoom(
            payload: $text,
            format: 'message',
            tokenOverride: $token,
            urlOverride: $endpoint,
            timeout: $timeout,
        );
    }

    protected function sendZoomFields(
        array $pairs,
        string $token,
        string $endpoint,
        int $timeout,
        ?string $head = null,
    ): ?array {
        $payload = ['head' => $head, 'body' => $pairs];

        return $this->postToZoom(
            payload: $payload,
            format: 'fields',
            tokenOverride: $token,
            urlOverride: $endpoint,
            timeout: $timeout,
        );
    }

    protected function sendZoomList(array $items, string $token, string $endpoint, int $timeout): ?array
    {
        // Legacy trait accepted ['message' => '...', 'items' => [...]] OR just items
        $payload = ['items' => $items];

        return $this->postToZoom(
            payload: $payload,
            format: 'list',
            tokenOverride: $token,
            urlOverride: $endpoint,
            timeout: $timeout,
        );
    }

    /**
     * Your existing token-mode HTTP poster.
     * Accepts: 'message'|'fields'|'list' (and 'full' if you already had it)
     */
    protected function postToZoom(
        array|string $payload,
        string $format = 'message',
        ?string $tokenOverride = null,
        ?string $urlOverride = null,
        ?int $timeout = null,
    ): ?array {
        $endpoint = $urlOverride;
        $token = $tokenOverride;
        $timeout = (int) ($timeout ?? 10);

        if (! $endpoint) {
            throw new \InvalidArgumentException('postToZoom: missing endpoint.');
        }
        if (! $token) {
            throw new \InvalidArgumentException('postToZoom: missing token for token-mode.');
        }

        $url = $endpoint.(str_contains($endpoint, '?') ? '&' : '?')."format={$format}";

        $req = Http::withHeaders([
            'Authorization' => $token, // RAW token, no "Bearer"
            'Content-Type' => 'application/json',
        ])
            ->timeout($timeout)
            ->retry(3, 200);

        if ($format === 'message') {
            $raw = is_string($payload) ? $payload : (string) ($payload['text'] ?? '');
            $jsonLiteral = json_encode($raw, JSON_UNESCAPED_UNICODE);
            $res = $req->withBody($jsonLiteral, 'application/json')->post($url);
        } else {
            $body = is_array($payload) ? $payload : [];
            $res = $req->post($url, $body);
        }

        $this->assertOk($res, 'Zoom token-mode request');

        $json = null;
        try {
            $json = $res->json();
        } catch (\Throwable $_) {
        }

        return ['ok' => true, 'status' => $res->status(), 'body' => $json ?? $res->body()];
    }

    /* ---------------- Signature flow ---------------- */

    protected function sendSigned(
        string $endpoint,
        string $secret,
        string $format,
        array|string $payload,
        string $inputForSignature,
        int $timeout,
    ): ?array {
        $ts = (int) floor(microtime(true) * 1000);
        $sig = $this->zSig($ts, $format, $inputForSignature, $secret);
        $url = $endpoint.(str_contains($endpoint, '?') ? '&' : '?')."format={$format}&timestamp={$ts}";

        $req = Http::withHeaders([
            'Authorization' => $sig,
            'Content-Type' => 'application/json',
        ])
            ->timeout($timeout)
            ->retry(3, 200);

        $resp = is_string($payload) ? $req->withBody($payload, 'application/json')->post($url) : $req->post($url, $payload);

        return ['ok' => $resp->successful(), 'status' => $resp->status(), 'body' => $resp->json() ?? $resp->body()];
    }

    protected function zSig(int $timestampMs, string $format, string $input, string $secret): string
    {
        $data = "{$format}&{$timestampMs}&{$input}";
        $raw = hash_hmac('sha256', $data, $secret, true);

        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '='); // base64url
    }

    /* ---- Signature flow (image upload helper endpoints) ----
         These assume your signature endpoint supports:
           - format=upload_init
           - format=upload_file
           - format=img
         Adjust if your server uses different params. */

    protected function zoomUploadInit(string $endpoint, string $secret, int $timeout): array
    {
        $payload = ['action' => 'init'];
        $res = $this->sendSigned($endpoint, $secret, 'upload_init', $payload, json_encode($payload), $timeout);
        if (! ($res['ok'] ?? false)) {
            throw new \RuntimeException('Zoom upload init failed: '.($res['body'] ?? ''));
        }
        $body = is_array($res['body']) ? $res['body'] : json_decode((string) $res['body'], true);

        return [
            'uploadLink' => $body['uploadLink'] ?? ($body['upload_link'] ?? ''),
            'uploadToken' => $body['uploadToken'] ?? ($body['upload_token'] ?? ''),
            'userId' => $body['userId'] ?? ($body['user_id'] ?? ''),
        ];
    }

    protected function zoomUploadFile(
        string $uploadLink,
        string $uploadToken,
        string $userId,
        string $localPath,
        int $timeout,
    ): string {
        $name = basename($localPath);
        $resp = Http::withHeaders([
            'Authorization' => "Bearer {$uploadToken}",
            'X-Zoom-UserId' => $userId,
        ])
            ->timeout($timeout)
            ->retry(3, 500)
            ->attach('file', fopen($localPath, 'r'), $name)
            ->post($uploadLink);

        if (! $resp->successful()) {
            throw new \RuntimeException("Zoom upload file failed: {$resp->status()} {$resp->body()}");
        }
        $json = $resp->json() ?? [];

        return $json['fileId'] ?? ($json['file_id'] ?? throw new \RuntimeException('Zoom upload: missing fileId.'));
    }

    protected function zoomSendImg(string $endpoint, string $secret, array $fileIds, string $text, int $timeout): ?array
    {
        $payload = ['files' => $fileIds, 'text' => $text];

        return $this->sendSigned(
            $endpoint,
            $secret,
            'img',
            $payload,
            json_encode($payload, JSON_UNESCAPED_UNICODE),
            $timeout,
        );
    }

    /* ---------------- Utilities ---------------- */

    protected function normalizeFields(array $fields): array
    {
        if (! empty($fields) && isset($fields[0]['key'])) {
            return array_map(function ($row) {
                return [
                    'key' => (string) ($row['key'] ?? ''),
                    'value' => $this->toScalar($row['value'] ?? ''),
                ];
            }, $fields);
        }
        $out = [];
        foreach ($fields as $k => $v) {
            $out[] = ['key' => (string) $k, 'value' => $this->toScalar($v)];
        }

        return $out;
    }

    protected function toFlatAssoc(array $pairs): array
    {
        $flat = [];
        foreach ($pairs as $row) {
            if (isset($row['key'])) {
                $flat[(string) $row['key']] = $this->toScalar($row['value'] ?? '');
            }
        }

        return $flat;
    }

    protected function toFlatObject(array $data, bool $listMode = false): array
    {
        if ($this->isAssoc($data)) {
            return array_map(fn ($v) => $this->toScalar($v), $data);
        }
        $out = [];
        foreach ($data as $i => $row) {
            $label = is_scalar($row) ? (string) $row : 'Item '.($i + 1);
            $out[$label] = $this->toScalar($row);
        }

        return $out;
    }

    protected function isAssoc(array $arr): bool
    {
        return $arr !== [] && array_keys($arr) !== range(0, count($arr) - 1);
    }

    protected function toScalar(mixed $v): string
    {
        return is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Resolve local path for image.
     * If $path is URL → downloads to tmp and returns [localPath, tmpPath].
     * If local file → returns [$path, null].
     */
    protected function resolveLocalImagePath(string $path): array
    {
        if (is_file($path)) {
            return [$path, null];
        }

        if (preg_match('~^https?://~i', $path)) {
            $tmp =
              sys_get_temp_dir().
              DIRECTORY_SEPARATOR.
              'zoom_img_'.
              Str::uuid().
              '.'.
              pathinfo(parse_url($path, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION);
            $bin = Http::timeout(20)->retry(2, 200)->get($path)->body();
            if ($bin === null || $bin === '') {
                throw new \RuntimeException('Failed to download image: empty response.');
            }
            file_put_contents($tmp, $bin);

            return [$tmp, $tmp];
        }

        throw new \InvalidArgumentException("Image path not found: {$path}");
    }

    /**
     * Override in your base class if you want a different tenant string.
     */
    protected function zoomTenantName(): ?string
    {
        // e.g., return TenantContext::getName();
        return null;
    }

    /**
     * Resolve an input (URL, absolute path, or Storage path) to a local temp file
     * that can be uploaded to Zoom. Returns [localPath, tempCreated(bool)].
     *
     * Accepts examples:
     *  - 'https://...'            (downloads to tmp)
     *  - '/var/app/storage/foo.jpg' (uses as-is)
     *  - 'tenants/fuji/foo.jpg' + $disk='BACKEND' (reads via Storage::disk and writes tmp)
     */
    protected function zResolveLocalForUpload(string $input, ?string $disk = null, int $timeout = 20): array
    {
        // 1) Already a local file path?
        if (is_file($input) && is_readable($input)) {
            return [$input, false];
        }

        // 2) Remote URL → download to tmp
        if (preg_match('~^https?://~i', $input)) {
            $resp = Http::timeout($timeout)->retry(2, 250)->get($input);
            if (! $resp->successful()) {
                throw new \RuntimeException("Failed to download URL for upload: {$resp->status()}");
            }
            $ext = pathinfo(parse_url($input, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'bin';
            $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'zoom_img_'.Str::uuid().'.'.$ext;
            if (file_put_contents($tmp, $resp->body()) === false) {
                throw new \RuntimeException('Failed to write temp file for URL download.');
            }

            return [$tmp, true];
        }

        // 3) Storage path via disk (works for local/S3/etc.)
        if ($disk) {
            $fs = Storage::disk($disk);
            if (! $fs->exists($input)) {
                throw new \RuntimeException("Storage file not found: disk={$disk}, path={$input}");
            }

            // Local adapters may provide a native path:
            if (method_exists($fs, 'path')) {
                try {
                    $native = $fs->path($input);
                    if ($native && is_file($native) && is_readable($native)) {
                        return [$native, false];
                    }
                } catch (\Throwable $e) {
                    // fall through to stream copy
                }
            }

            // Fallback: stream to a temp file (works for S3 etc.)
            $read = $fs->readStream($input);
            if (! $read) {
                throw new \RuntimeException('Failed to read Storage stream for upload.');
            }
            $ext = pathinfo($input, PATHINFO_EXTENSION) ?: 'bin';
            $tmp = sys_get_temp_dir().DIRECTORY_SEPARATOR.'zoom_img_'.Str::uuid().'.'.$ext;
            $out = fopen($tmp, 'w');
            if (! $out) {
                if (is_resource($read)) {
                    fclose($read);
                }
                throw new \RuntimeException('Failed to create temp file for Storage stream.');
            }
            stream_copy_to_stream($read, $out);
            if (is_resource($read)) {
                fclose($read);
            }
            fclose($out);

            return [$tmp, true];
        }

        throw new \InvalidArgumentException('Input is neither a file path, a URL, nor a known Storage path with disk.');
    }

    /**
     * Signature: init → upload → send img
     * $files can be a single input (string) or a list of inputs (string[])
     * Each input can be a URL, absolute path, or Storage path (when $disk provided)
     */
    protected function zSendSignatureImages(
        string $endpoint,
        string $secret,
        string $text,
        string|array $files,
        ?string $disk = null,
        ?int $timeout = 20,
    ): ?array {
        $timeout = (int) ($timeout ?? 20);
        $inputs = is_array($files) ? $files : [$files];

        // 1) init
        $ts = (int) floor(microtime(true) * 1000);
        $sig = $this->zSig($ts, 'upload', '', $secret);
        $initUrl = $endpoint.(str_contains($endpoint, '?') ? '&' : '?')."format=upload&timestamp={$ts}";

        $initRes = Http::withHeaders([
            'Authorization' => $sig,
            'Content-Type' => 'application/json',
        ])
            ->timeout($timeout)
            ->post($initUrl);

        if (! $initRes->successful()) {
            throw new \RuntimeException("Upload init failed: {$initRes->status()} {$initRes->body()}");
        }

        $uploadLink = $initRes->header('UploadLink') ?? ($initRes->json('uploadLink') ?? null);
        $uploadToken = $initRes->header('UploadToken') ?? ($initRes->json('uploadToken') ?? null);
        $userId = $initRes->header('UploadUserId') ?? ($initRes->json('userId') ?? null);
        if (! $uploadLink || ! $uploadToken || ! $userId) {
            throw new \RuntimeException('Upload init missing link/token/userId.');
        }

        // 2) upload each file
        $fileIds = [];
        $temps = [];
        try {
            foreach ($inputs as $input) {
                [$local, $tempCreated] = $this->zResolveLocalForUpload($input, $disk, $timeout);
                if ($tempCreated) {
                    $temps[] = $local;
                }

                $resp = Http::withHeaders([
                    'Authorization' => "Bearer {$uploadToken}",
                    'X-Zoom-UserId' => $userId,
                ])
                    ->timeout($timeout)
                    ->retry(3, 300)
                    ->attach('file', fopen($local, 'r'), basename($local))
                    ->post($uploadLink);

                if (! $resp->successful()) {
                    throw new \RuntimeException("Upload file failed: {$resp->status()} {$resp->body()}");
                }
                $json = $resp->json() ?? [];
                $fileId = $json['fileId'] ?? ($json['file_id'] ?? null);
                if (! $fileId) {
                    // some implementations return header instead:
                    $fileId = $resp->header('Zoom-File-ID');
                }
                if (! $fileId) {
                    throw new \RuntimeException('Upload OK but fileId missing.');
                }
                $fileIds[] = $fileId;
            }
        } finally {
            foreach ($temps as $tmp) {
                @unlink($tmp);
            }
        }

        // 3) send img
        $payload = [['text' => (string) $text, 'img' => array_values($fileIds)]];
        $ts2 = (int) floor(microtime(true) * 1000);
        $jsonStr = json_encode($payload, JSON_UNESCAPED_UNICODE);
        $sig2 = $this->zSig($ts2, 'img', (string) $jsonStr, $secret);

        $imgUrl = $endpoint.(str_contains($endpoint, '?') ? '&' : '?')."format=img&timestamp={$ts2}";
        $imgRes = Http::withHeaders([
            'Authorization' => $sig2,
            'Content-Type' => 'application/json',
        ])
            ->timeout($timeout)
            ->post($imgUrl, $payload);

        return [
            'ok' => $imgRes->successful(),
            'status' => $imgRes->status(),
            'body' => $imgRes->json() ?? $imgRes->body(),
            'fileIds' => $fileIds,
        ];
    }

    // Always call this for signature-mode requests.
    protected function zSignedRequest(
        string $endpoint,
        string $format, // 'message'|'fields'|'list'|'upload'|'img'
        array|string $payload, // string for 'message', JSON-able array for others
        string $secret,
        int $timeout = 10,
    ): Response {
        if (! $endpoint) {
            throw new \InvalidArgumentException('zSignedRequest: missing endpoint.');
        }
        if (! $secret) {
            throw new \InvalidArgumentException('zSignedRequest: missing secret.');
        }

        $ts = (int) floor(microtime(true) * 1000);
        $url = $endpoint.(str_contains($endpoint, '?') ? '&' : '?')."format={$format}&timestamp={$ts}";

        if ($format === 'message') {
            $text = is_string($payload) ? $payload : (string) ($payload['text'] ?? '');
            $sig = $this->zSig($ts, $format, $text, $secret);
            $jsonString = json_encode($text, JSON_UNESCAPED_UNICODE);

            $res = Http::withHeaders([
                'Authorization' => $sig,
                'Content-Type' => 'application/json',
            ])
                ->timeout($timeout)
                ->retry(3, 200)
                ->withBody($jsonString, 'application/json')
                ->post($url);

            $this->assertOk($res, "Zoom signature-mode {$format}");

            return $res;
        }

        $body = is_array($payload) ? $payload : [];
        $jsonString = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $sig = $this->zSig($ts, $format, $jsonString, $secret);

        $res = Http::withHeaders([
            'Authorization' => $sig,
            'Content-Type' => 'application/json',
        ])
            ->timeout($timeout)
            ->retry(3, 200)
            ->withBody($jsonString, 'application/json')
            ->post($url);

        $this->assertOk($res, "Zoom signature-mode {$format}");

        return $res;
    }
}
