<?php

namespace App\Http\Controllers\Tenant\Back\Webhook;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Log;
use Throwable;

class TeamsController extends Controller
{
    /** Build a Guzzle client with env-aware TLS verify. */
    protected function http(array $overrides = []): Client
    {
        // ここで　情報を更新してください。
        // https://portal.azure.com/#view/Microsoft_AAD_RegisteredApps/ApplicationMenuBlade/~/Overview/appId/d7fdc7e1-73bf-4fec-859b-21dddfe9ab75/objectId/523c3487-ded8-4bbb-a67b-527a4ce2c954/isMSAApp~/false/defaultBlade/Overview/appSignInAudience/AzureADandPersonalMicrosoftAccount/servicePrincipalCreated~/true
        $isLocalInsecure = (bool) env('MS_INSECURE_LOCAL', false);
        $base = $isLocalInsecure
          ? ['timeout' => 15, 'verify' => false]
          : ['timeout' => 15, 'verify' => '/etc/pki/ca-trust/extracted/pem/tls-ca-bundle.pem'];

        $client = new Client(array_replace($base, $overrides));

        // TEMP DEBUG: confirm what Guzzle will use
        Log::info('Guzzle verify flag', [
            'verify' => $client->getConfig('verify'),
            'env' => app()->environment(),
            'MS_INSECURE_LOCAL' => $isLocalInsecure,
        ]);
        Log::info('SECRET LEN', ['len' => strlen(env('MS_CLIENT_SECRET'))]);

        return $client;
    }

    // ------------- STEP 0: optional login starter -------------
    public function login()
    {
        $params = http_build_query([
            'client_id' => env('MS_CLIENT_ID'),
            'response_type' => 'code',
            'redirect_uri' => env('MS_REDIRECT_URI'),
            'scope' => 'openid offline_access ChannelMessage.Send Team.ReadBasic.All',
            'prompt' => 'select_account',
            'state' => 'customvalue123', // your own CSRF/state value
        ]);

        return redirect()->away(
            'https://login.microsoftonline.com/'.env('MS_TENANT_ID')."/oauth2/v2.0/authorize?$params",
        );
    }

    // ------------- STEP 1: handle redirect; exchange code; store refresh; send message -------------
    public function teamsToken(Request $r)
    {
        Log::info('OAuth callback payload', $r->all());

        $code = $r->input('code');
        if (! $code) {
            return response()->json(['ok' => false, 'error' => 'missing_code'], 400);
        }

        // Exchange authorization code -> tokens
        $token = $this->exchangeCodeForTokens($code);
        // after exchangeCodeForTokens()
        Log::info('Token', $token ?? null);

        // Persist tokens. In production, store per user in DB; here we use cache demo.
        // Key by your app's user id or Azure oid from id_token if you parse it.
        $cacheKey = 'ms_tokens:demo_user';
        Cache::put($cacheKey, $token, now()->addDays(30)); // refresh_token is long-lived; we keep record

        // Try to post a message using the fresh access token
        $accessToken = $token['access_token'];
        $teamId = env('MS_DEFAULT_TEAM_ID');
        $channelId = env('MS_DEFAULT_CHANNEL_ID');

        $message = 'Hello from Graph API via Laravel  ('.now()->toDateTimeString().')';

        $ok = $this->postTeamsMessage($accessToken, $teamId, $channelId, $message);

        // If access token expired/invalid (unlikely right after exchange), refresh and retry once
        if (! $ok && $this->wasUnauthorizedLastCall()) {
            $refreshed = $this->refreshAccessToken($token['refresh_token']);
            if ($refreshed && ! empty($refreshed['access_token'])) {
                // update cache
                Cache::put($cacheKey, $refreshed, now()->addDays(30));
                $ok = $this->postTeamsMessage($refreshed['access_token'], $teamId, $channelId, $message.' (after refresh)');
            }
        }

        return response()->json([
            'ok' => $ok,
            'info' => $ok ? 'Message posted to Teams channel.' : 'Failed to post message.',
        ]);
    }

    // ------------- Helper: exchange code -> tokens -------------
    protected function exchangeCodeForTokens(string $code): array
    {
        $client = $this->http();
        $res = $client->post('https://login.microsoftonline.com/'.env('MS_TENANT_ID').'/oauth2/v2.0/token', [
            'form_params' => [
                'client_id' => env('MS_CLIENT_ID'),
                'client_secret' => env('MS_CLIENT_SECRET'),
                'grant_type' => 'authorization_code',
                'code' => $code,
                'redirect_uri' => env('MS_REDIRECT_URI'),
            ],
        ]);

        $body = json_decode((string) $res->getBody(), true);

        return [
            'access_token' => $body['access_token'] ?? null,
            'refresh_token' => $body['refresh_token'] ?? null,
            'expires_at' => isset($body['expires_in'])
              ? Carbon::now()->addSeconds($body['expires_in'])->toIso8601String()
              : null,
            'scope' => $body['scope'] ?? null,
            'id_token' => $body['id_token'] ?? null,
        ];
    }

    // ------------- Helper: refresh access token using refresh_token -------------
    protected function refreshAccessToken(string $refreshToken): ?array
    {
        try {
            $client = $this->http();
            $res = $client->post('https://login.microsoftonline.com/'.env('MS_TENANT_ID').'/oauth2/v2.0/token', [
                'form_params' => [
                    'client_id' => env('MS_CLIENT_ID'),
                    'client_secret' => env('MS_CLIENT_SECRET'),
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $refreshToken,
                ],
            ]);

            $body = json_decode((string) $res->getBody(), true);

            return [
                'access_token' => $body['access_token'] ?? null,
                'refresh_token' => $body['refresh_token'] ?? $refreshToken,
                'expires_at' => isset($body['expires_in'])
                  ? Carbon::now()->addSeconds($body['expires_in'])->toIso8601String()
                  : null,
                'scope' => $body['scope'] ?? null,
                'id_token' => $body['id_token'] ?? null,
            ];
        } catch (Throwable $e) {
            Log::error('Refresh token failed', ['e' => $e->getMessage()]);

            return null;
        }
    }

    // ------------- Helper: post to Teams channel via Graph -------------
    protected function postTeamsMessage(string $accessToken, string $teamId, string $channelId, string $content): bool
    {
        try {
            $client = $this->http();
            $res = $client->post("https://graph.microsoft.com/v1.0/teams/{$teamId}/channels/{$channelId}/messages", [
                'headers' => [
                    'Authorization' => "Bearer {$accessToken}",
                    'Content-Type' => 'application/json',
                ],
                'json' => [
                    'body' => [
                        'contentType' => 'html',
                        'content' => e($content),
                    ],
                ],
            ]);

            $code = $res->getStatusCode();
            $this->lastStatus = $code;

            return $code >= 200 && $code < 300;
        } catch (ClientException $e) {
            $this->lastStatus = $e->getResponse()?->getStatusCode();
            Log::warning('Graph post failed (client)', [
                'status' => $this->lastStatus,
                'body' => (string) $e->getResponse()?->getBody(),
            ]);

            return false;
        } catch (Throwable $e) {
            $this->lastStatus = null;
            Log::error('Graph post failed (other)', ['error' => $e->getMessage()]);

            return false;
        }
    }

    protected ?int $lastStatus = null;

    protected function wasUnauthorizedLastCall(): bool
    {
        return $this->lastStatus === 401 || $this->lastStatus === 403;
    }
}
