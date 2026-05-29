<?php

// app/Http/Traits/SendsZoomWebhook.php

namespace App\Http\Traits;

use Illuminate\Support\Facades\Http;

trait SendsZoomWebhook
{
    /**
     * Post to Zoom Incoming Webhook.
     *
     * @param  array|string  $payload  String for 'message', array/object for others
     * @param  string  $format  'message'|'fields'|'list'|'full'|'upload'|'img'
     * @param  string|null  $tokenOverride  Token or signature (Authorization header)
     * @param  string|null  $urlOverride  Webhook endpoint
     */
    protected function postToZoom(
        array|string $payload,
        string $format = 'message',
        ?string $tokenOrSig = null, // token for token-mode; ignored in signature-mode
        ?string $urlOverride = null,
        ?int $timeout = null,
        bool $signature = false, // <<< switch here
        ?string $secret = null, // <<< required when $signature = true
    ): ?array {
        $endpoint = $urlOverride;
        $timeout = (int) ($timeout ?? 10);

        if (! $endpoint) {
            throw new \InvalidArgumentException('Zoom webhook missing endpoint');
        }
        if ($signature && ! $secret) {
            throw new \InvalidArgumentException('Zoom webhook: signature mode requires $secret');
        }
        if (! $signature && ! $tokenOrSig) {
            throw new \InvalidArgumentException('Zoom webhook: token mode requires token');
        }

        // Build URL (always ?format=..., add &timestamp=... for signature-mode)
        $url = $this->zoomUrlWithFormat($endpoint, $format);
        $ts = null;
        if ($signature) {
            $ts = (int) floor(microtime(true) * 1000);
            $url .= "&timestamp={$ts}";
        }

        $req = Http::timeout($timeout)->retry(3, 200);
        $headers = ['Content-Type' => 'application/json'];
        $res = null;

        if ($signature) {
            // Signature-mode: Authorization header is the signature
            if ($format === 'message') {
                $text = is_string($payload) ? $payload : (string) ($payload['text'] ?? '');
                $json = json_encode($text, JSON_UNESCAPED_UNICODE);
                $sig = $this->zSig($ts, $format, $text, (string) $secret);
                $headers['Authorization'] = $sig;

                $res = $req->withHeaders($headers)->withBody($json, 'application/json')->post($url);
            } elseif ($format === 'upload') {
                $sig = $this->zSig($ts, 'upload', '', (string) $secret);
                $headers['Authorization'] = $sig;

                $res = $req->withHeaders($headers)->post($url);
            } else {
                $body = $this->normalizeZoomPayload($payload, $format);
                $jsonStr = json_encode($body, JSON_UNESCAPED_UNICODE);
                $sig = $this->zSig($ts, $format, (string) $jsonStr, (string) $secret);
                $headers['Authorization'] = $sig;

                $res = $req->withHeaders($headers)->post($url, $body);
            }
        } else {
            // Token-mode: Authorization is the RAW verification token (no "Bearer ")
            $headers['Authorization'] = (string) $tokenOrSig;

            if ($format === 'message') {
                $text = is_string($payload) ? $payload : (string) ($payload['text'] ?? '');
                $json = json_encode($text, JSON_UNESCAPED_UNICODE);

                $res = $req->withHeaders($headers)->withBody($json, 'application/json')->post($url);
            } elseif ($format === 'upload') {
                $res = $req->withHeaders($headers)->post($url); // explicit empty POST
            } else {
                $body = $this->normalizeZoomPayload($payload, $format);
                $res = $req->withHeaders($headers)->post($url, $body);
            }
        }

        if (! $res->successful()) {
            // Surface exact failure
            throw new \RuntimeException(sprintf('Zoom webhook failed (%d): %s', $res->status(), $res->body() ?? '<empty>'));
        }

        // Success: keep your original success return shape
        $json = null;
        try {
            $json = $res->json();
        } catch (\Throwable $_) {
        }

        return ['ok' => true, 'status' => $res->status(), 'body' => $json ?? $res->body()];
    }

    /** Convenience: plain text (message) */
    protected function sendZoomText(
        string $text,
        ?string $token = null,
        ?string $url = null,
        bool $signature = false,
        ?string $secret = null,
        ?int $timeout = null,
    ): ?array {
        return $this->postToZoom(
            payload: $text,
            format: 'message',
            tokenOrSig: $token,
            urlOverride: $url,
            timeout: $timeout,
            signature: $signature,
            secret: $secret,
        );
    }

    /** Convenience: key/value "fields" (flat object) */
    protected function sendZoomFields(
        array $pairs,
        string $tokenOrNull,
        string $endpoint,
        int $timeout,
        bool $signature = false,
        ?string $secret = null,
    ): ?array {
        $flat = $this->toFlatObject($pairs, listMode: false); // ensure flat assoc

        return $this->postToZoom(
            payload: $flat,
            format: 'fields',
            tokenOrSig: $tokenOrNull,
            urlOverride: $endpoint,
            timeout: $timeout,
            signature: $signature,
            secret: $secret,
        );
    }

    /**
     * base64url without padding
     */
    public function base64url(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    /**
     * Compute Zoom signature for signature-mode Incoming Webhook.
     *
     * @param  string  $format  'message'|'fields'|'list'|'img'|...
     * @param  string  $input  For 'message': the raw message text (not JSON).
     *                         For others:   JSON-encoded payload string.
     * @param  string  $secret  Shared secret from `/inc connect -s`
     * @param  int|null  $tsMs  Optional timestamp (ms). If null, now().
     * @return array{sig:string, ts:int}
     */
    public function zoom_signature(string $format, string $input, string $secret, ?int $tsMs = null): array
    {
        $tsMs = $tsMs ?? (int) floor(microtime(true) * 1000);
        $data = "{$format}&{$tsMs}&{$input}";
        $raw = hash_hmac('sha256', $data, $secret, true);

        return ['sig' => base64url($raw), 'ts' => $tsMs];
    }

    /** Convenience: list (flat object) */
    protected function sendZoomList(
        array $items,
        ?string $token = null,
        ?string $url = null,
        bool $signature = false,
        ?string $secret = null,
        ?int $timeout = null,
    ): ?array {
        $flat = $this->toFlatObject($items, listMode: true);

        return $this->postToZoom($flat, 'list', $token, $url, $timeout, $signature, $secret);
    }

    /** Convenience: full (rich) — pass through */
    protected function sendZoomFull(array $card, ?string $token = null, ?string $url = null): ?array
    {
        return $this->postToZoom($card, 'full', $token, $url);
    }

    /**
     * Start an upload request (no body).
     * Requires a signature connection (/inc connect -s).
     */
    protected function sendZoomUploadInit(?string $url = null, ?string $secret = null, ?int $timeout = null): ?array
    {
        // signature=true, empty payload, format=upload
        return $this->postToZoom([], 'upload', null, $url, $timeout, true, $secret);
    }

    /**
     * Send an image message with uploaded file IDs (signature connection only).
     * Payload: [{"text":"input message","img":["fileId1","fileId2"]}]
     */
    protected function sendZoomImg(
        array $fileIds,
        string $text = '',
        ?string $url = null,
        ?string $secret = null,
        ?int $timeout = null,
    ): ?array {
        $payload = [['text' => $text, 'img' => array_values($fileIds)]];

        return $this->postToZoom($payload, 'img', null, $url, $timeout, true, $secret);
    }

    /* ----------------------- internals ----------------------- */

    protected function zoomHeaders(string $token): array
    {
        return [
            'Authorization' => $token, // token or signature, depending on your connection type
            'Content-Type' => 'application/json',
        ];
    }

    protected function zoomUrlWithFormat(string $baseUrl, string $format): string
    {
        return $baseUrl.(str_contains($baseUrl, '?') ? '&' : '?').'format='.$format;
    }

    /**
     * Normalize payloads to match Zoom’s documented shapes.
     */
    protected function normalizeZoomPayload(array|string $payload, string $format): array
    {
        switch ($format) {
            case 'list':
            case 'fields':
                // Zoom expects a flat assoc object: { "Label": "Value", ... }
                // Accept either assoc or list-of-pairs and convert.
                if (is_array($payload)) {
                    // Already assoc?
                    $isAssoc = $this->isAssoc($payload);
                    if ($isAssoc) {
                        return array_map(
                            fn ($v) => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                            $payload,
                        );
                    }

                    // list → maybe [{key,value}, ...] or ["a","b"]
                    return $this->toFlatObject($payload, listMode: $format === 'list');
                }

                return []; // fallback

            case 'img':
            case 'full':
                return is_array($payload) ? $payload : [];

            default:
                return is_array($payload) ? $payload : [];
        }
    }

    /**
     * Convert inputs into the flat object Zoom expects for fields/list.
     * Accepts:
     *  - assoc:             ['A' => 'a', 'B' => 'b']                 -> as-is (values stringified)
     *  - list of scalars:   ['a','b']                                -> {'Item 1':'a','Item 2':'b'}
     *  - list of pairs:     [['key'=>'A','value'=>'a'], ...]         -> {'A':'a', ...}
     *  - list of objects:   [(object)['key'=>'A','value'=>'a'], ...] -> {'A':'a', ...}
     */
    protected function toFlatObject(array $data, bool $listMode = false): array
    {
        // Assoc → cast values to strings; stringify non-scalars
        if ($this->isAssoc($data)) {
            return array_map(
                fn ($v) => is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $data,
            );
        }

        $out = [];
        foreach ($data as $i => $row) {
            // Normalize row to array if it's an object (stdClass etc.)
            if (is_object($row)) {
                // Only pull what we need to avoid dumping unknown props
                $row = (array) $row;
            }

            // Pair shape: ['key'=>..., 'value'=>...]
            if (is_array($row) && (array_key_exists('key', $row) || array_key_exists('value', $row))) {
                $k = (string) ($row['key'] ?? '');
                $v = $row['value'] ?? '';

                if ($k !== '') {
                    $out[$k] = is_scalar($v) ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

                    continue;
                }
                // fall through to label mode if key empty
            }

            // Scalar or unknown shape → label as "Item N"
            $label = is_scalar($row) ? (string) $row : 'Item '.($i + 1);
            $out[$label] = is_scalar($row)
              ? (string) $row
              : json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        return $out;
    }

    /**
     * Token-mode or Signature-mode "image" helper:
     * - Token mode: sends a fields card with a clickable Image URL.
     * - Signature mode: still uses format=fields here (img upload lives elsewhere).
     */
    protected function sendZoomImage(
        string $imageUrl,
        ?string $alt = null,
        ?string $token = null, // token for token-mode (raw, no "Bearer")
        ?string $url = null, // endpoint
        ?int $timeout = null,
        bool $signature = false, // <<< pass true for signature-mode
        ?string $secret = null, // <<< required when $signature = true
    ): ?array {
        // 1) Ensure absolute URL for Zoom client
        if (! preg_match('~^https?://~i', $imageUrl)) {
            try {
                $imageUrl = url($imageUrl);
            } catch (\Throwable $e) {
            }
        }

        // 2) Flat object (what ?format=fields expects)
        $title = $alt ?: (pathinfo(parse_url($imageUrl, PHP_URL_PATH) ?? '', PATHINFO_BASENAME) ?: 'image');
        $payload = [
            'Title' => (string) $title,
            'Image' => (string) $imageUrl, // Zoom renders as clickable link
        ];

        // 3) Send as fields (token or signature)
        return $this->postToZoom(
            payload: $payload,
            format: 'fields',
            tokenOrSig: $token, // in signature-mode this is ignored
            urlOverride: $url,
            timeout: $timeout,
            signature: $signature,
            secret: $secret,
        );
    }

    /* ---------- Signature helpers (for /inc connect -s connections) ---------- */

    protected function zSig(int $timestampMs, string $format, string $input, string $secret): string
    {
        $data = "{$format}&{$timestampMs}&{$input}";
        $raw = hash_hmac('sha256', $data, $secret, true);

        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '='); // base64url
    }

    protected function zoomUploadInit(string $endpoint, string $secret): array
    {
        $ts = (int) floor(microtime(true) * 1000);
        $sig = $this->zSig($ts, 'upload', '', $secret);
        $url = $endpoint.(str_contains($endpoint, '?') ? '&' : '?')."format=upload&timestamp={$ts}";

        $res = Http::withHeaders([
            'Authorization' => $sig,
            'Content-Type' => 'application/json',
        ])->post($url);

        if (! $res->successful()) {
            throw new \RuntimeException("Upload init failed: {$res->status()} {$res->body()}");
        }

        return [
            'uploadLink' => $res->header('UploadLink'),
            'uploadToken' => $res->header('UploadToken'),
            'userId' => $res->header('UploadUserId'),
        ];
    }

    protected function zoomUploadFile(string $uploadLink, string $uploadToken, string $userId, string $localPath): string
    {
        $res = Http::withToken($uploadToken) // Bearer
            ->withHeaders([
                'Zoom-File-Meta' => json_encode(['ownerType' => 'user', 'ownerId' => $userId], JSON_UNESCAPED_SLASHES),
            ])
            ->attach('file', fopen($localPath, 'r'), basename($localPath))
            ->post($uploadLink);

        if (! $res->successful()) {
            throw new \RuntimeException("Upload failed: {$res->status()} {$res->body()}");
        }

        $fileId = $res->header('Zoom-File-ID');
        if (! $fileId) {
            throw new \RuntimeException('Upload OK but Zoom-File-ID header missing');
        }

        return $fileId;
    }

    protected function zoomSendImg(string $endpoint, string $secret, array $fileIds, string $text): void
    {
        $ts = (int) floor(microtime(true) * 1000);
        $sig = $this->zSig($ts, 'img', $text, $secret);
        $url = $endpoint.(str_contains($endpoint, '?') ? '&' : '?')."format=img&timestamp={$ts}";

        Http::withHeaders([
            'Authorization' => $sig,
            'Content-Type' => 'application/json',
        ])->post($url, [['text' => $text, 'img' => array_values($fileIds)]]);
    }

    /**
     * Resolve a usable local path for the image.
     * If $input is a URL → download to a temp file and return [path, tempPath].
     * If $input is a local path → return [path, null].
     * Throws RuntimeException on failure.
     */
    private function resolveLocalImagePath(string $input): array
    {
        // Absolute/relative local file?
        if (is_file($input) && is_readable($input)) {
            return [realpath($input) ?: $input, null];
        }

        // URL? Download to temp
        if (filter_var($input, FILTER_VALIDATE_URL)) {
            $resp = Http::timeout(20)->get($input);
            if (! $resp->successful()) {
                throw new \RuntimeException("Failed to fetch image URL: {$resp->status()} {$resp->body()}");
            }
            $bytes = $resp->body();
            if ($bytes === '' || $bytes === null) {
                throw new \RuntimeException('Empty body when downloading image from URL');
            }

            // Create tmp with same extension if possible
            $ext = pathinfo(parse_url($input, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION) ?: 'bin';
            $tmp = tempnam(sys_get_temp_dir(), 'zoom_img_');
            $temp = $tmp.'.'.$ext;
            @rename($tmp, $temp);

            if (file_put_contents($temp, $bytes) === false) {
                @unlink($temp);
                throw new \RuntimeException('Failed to write temp image file');
            }

            return [$temp, $temp]; // [localPath, tempPath]
        }

        // Not a file and not a valid URL
        throw new \RuntimeException("Image path is neither a file nor a URL: {$input}");
    }

    /** Convenience: assoc check reused in list building (keep if not already present) */
    protected function isAssoc(array $arr): bool
    {
        return $arr !== [] && array_keys($arr) !== range(0, count($arr) - 1);
    }
}
