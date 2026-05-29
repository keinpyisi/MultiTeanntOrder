<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Traits\UtalityTraits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class DeliveryJson
 *
 * Handles JSON-based operations related to delivery services and delivery times
 * in a tenant-specific context. Includes CRUD functionality and CSV import support.
 */
class HomeJson extends Controller
{
    use UtalityTraits;

    /**
     * Inject delivery service and interface dependencies.
     */
    public function __construct() {}

    /**
     * Get a list of delivery services.
     *
     * @return JsonResponse
     */
    public function getAddressFromPostAPI(Request $requests, $tenant_name, $postal_code)
    {
        $url = "https://jp-postal-code-api.ttskch.com/api/v1/{$postal_code}.json";
        if (App::environment('production')) {
            $response = Http::get($url);
        } else {
            $response = Http::withOptions([
                'verify' => false,
            ])->get($url);
        }

        // ステータス確認
        if ($response->failed()) {
            // ① ログにステータスコードとレスポンスボディを出力
            log_message('郵便番号APIリクエスト失敗', [
                'zip' => $postal_code,
                'status' => $response->status(), // HTTPステータス
                'body' => $response->body(), // 生レスポンス
                'json' => $response->json(), // JSONパース結果（あれば）
            ]);

            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, [
                'message' => '住所取得に失敗しました',
                'url' => $url,
                'status' => $response->status(),
                'error' => $response->json() ?: $response->body(),
            ]);
        }

        // 成功時はそのまま返却
        return $this->send_api(Response::HTTP_OK, $response->json());
    }

    public function getLonLatFromAddress(Request $requests, $tenant_name, $address)
    {
        $url = 'https://msearch.gsi.go.jp/address-search/AddressSearch?q='.urlencode($address);
        if (App::environment('production')) {
            $response = Http::get($url);
        } else {
            $response = Http::withOptions([
                'verify' => false,
            ])->get($url);
        }
        // ステータス確認
        if ($response->failed()) {
            // ① ログにステータスコードとレスポンスボディを出力
            log_message('LonLatAPIリクエスト失敗', [
                'zip' => $address,
                'status' => $response->status(), // HTTPステータス
                'body' => $response->body(), // 生レスポンス
                'json' => $response->json(), // JSONパース結果（あれば）
            ]);

            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, [
                'message' => '経度取得に失敗しました',
                'url' => $url,
                'status' => $response->status(),
                'error' => $response->json() ?: $response->body(),
            ]);
        }

        // 成功時はそのまま返却
        return $this->send_api(Response::HTTP_OK, $response->json());
    }
}
