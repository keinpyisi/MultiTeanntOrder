<?php

namespace App\Http\Controllers\Tenant\Back\Webhook;

use App\Enums\NotiType;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Jobs\TenantNotificationJob;
use App\Http\Traits\SecureToken;
use App\Http\Traits\SendsTeamsChat;
use App\Http\Traits\TenantNotificationTrait;
use App\Http\Traits\ZoomNotifier;
use App\Enums\Tenant as TenantEnum;
use App\Models\Tenant\Back\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Validator;
use Log;

class NotificationController extends Controller
{
    use SendsTeamsChat;
    use TenantNotificationTrait, ZoomNotifier {
        TenantNotificationTrait::changeDB insteadof ZoomNotifier;
    }

    /**
     * External webhook — insert a notification into the target tenant DB/schema.
     */
    public function webhook(Request $r)
    {
        $data = Validator::make($r->all(), [
            'tenant_slug' => ['required', 'string', 'max:100'],
            'message' => ['required', 'string'],
            'title' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:50'],
            'user_id' => ['nullable', 'integer', 'min:1'],
            'meta' => ['nullable', 'array'],
        ])->validate();

        TenantNotificationJob::dispatch(
            tenant: $data['tenant_slug'],
            message: $data['message'],
            type: NotiType::SUCCESS,
            userId: $data['user_id'],
            extra: [],
        );

        return response()->json(['status' => 'ok']);
    }

    /**
     * List notifications for current tenant connection.
     */
    public function index(Request $r)
    {
        $userId = current_user()->id;
        $noti_toggle = TenantContext::get(TenantContextKey::NOTI_AUTH_TOGGLE->value);
        $items = [];
        if ($noti_toggle) {
            $items = $this->tnListVisible($userId, 100);
        }

        // Build price-change info for latest_with_warning tenants
        $priceChangedProducts = [];
        $pricePolicy = TenantContext::get(TenantContextKey::ORDER_PRICE_POLICY->value) ?? 'fixed_at_cart';

        if ($pricePolicy === 'latest_with_warning') {
            $cacheKey = current_tenant()."_notification_price_changes:{$userId}";
            $priceChangedProducts = Cache::remember($cacheKey, 300, function () use ($userId) {
                $changed = [];
                $cartItems = Cart::where('user_id', $userId)
                    ->where('del_flag', Cart::STATUS_ACTIVE)
                    ->whereNotNull('unit_price_at_add')
                    ->with(['product', 'product.prices'])
                    ->get();

                foreach ($cartItems as $item) {
                    if (! $item->product) {
                        continue;
                    }
                    $snapshotPrice = (float) $item->unit_price_at_add;

                    // Resolve the "current" price for the same tier the user had at add-time.
                    // If max_day_snapshot is set (rental/tiered), find the matching tier price;
                    // otherwise fall back to default_price.
                    $currentPrice = (float) ($item->product->default_price ?? 0);
                    $snapshotMaxDay = $item->max_day_snapshot;
                    if ($snapshotMaxDay !== null && $item->product->prices) {
                        foreach ($item->product->prices as $tier) {
                            $tierMaxDay = (int) (is_array($tier) ? ($tier['max_day'] ?? 0) : ($tier->max_day ?? 0));
                            if ($tierMaxDay === (int) $snapshotMaxDay) {
                                $tierPrice = (float) (is_array($tier) ? ($tier['price'] ?? 0) : ($tier->price ?? 0));
                                if ($tierPrice > 0) {
                                    $currentPrice = $tierPrice;
                                }
                                break;
                            }
                        }
                    }

                    $currentProductName = $item->product->product_name;
                    $currentProductCd = $item->product->product_cd;
                    $currentSize = $item->product->size;
                    $currentLots = $item->product->lots;
                    $currentMaxDay = $item->product->default_price_max_day;

                    $snapshotProductName = $item->product_name_snapshot;
                    $snapshotProductCd = $item->product_cd_snapshot;
                    $snapshotSize = $item->size_snapshot;
                    $snapshotLots = $item->lots_snapshot;
                    // $snapshotMaxDay already resolved above for price tier lookup

                    // Only flag as changed when we actually have a snapshot to compare against.
                    // If snapshot is null (item added before snapshot columns existed), treat as unchanged.
                    $priceChanged = $snapshotPrice !== $currentPrice;
                    $nameChanged = $snapshotProductName !== null && (string) $snapshotProductName !== (string) $currentProductName;
                    $cdChanged = $snapshotProductCd !== null && (string) $snapshotProductCd !== (string) $currentProductCd;

                    // Fuji specific: currentSize is often a list (e.g. "W1200, ASA, BBB")
                    $sizeChanged = $snapshotSize !== null && (string) $snapshotSize !== (string) $currentSize;
                    if ($sizeChanged && current_tenant() === TenantEnum::FUJI->value && $snapshotSize !== null && $currentSize !== null) {
                        $options = array_map('trim', explode(',', $currentSize));
                        if (in_array((string) $snapshotSize, $options, true)) {
                            $sizeChanged = false;
                        }
                    }

                    $lotsChanged = $snapshotLots !== null && (int) $snapshotLots !== (int) $currentLots;
                    $maxDayChanged = $snapshotMaxDay !== null && (int) $snapshotMaxDay !== (int) $currentMaxDay;

                    if ($priceChanged || $nameChanged || $cdChanged || $sizeChanged || $lotsChanged || $maxDayChanged) {
                        $changed[] = [
                            'product_id' => $item->product->product_id,
                            'product_name' => $snapshotProductName ?? $currentProductName,
                            'product_cd' => $snapshotProductCd ?? $currentProductCd,
                            'lots' => $snapshotLots ?? $currentLots,
                            'size' => $snapshotSize ?? $currentSize,
                            'category_name' => $item->category_name_snapshot,
                            'old_price' => $snapshotPrice,
                            'new_price' => $currentPrice,
                            // Include changed flags and new values for frontend
                            'price_changed' => $priceChanged,
                            'name_changed' => $nameChanged,
                            'cd_changed' => $cdChanged,
                            'size_changed' => $sizeChanged,
                            'lots_changed' => $lotsChanged,
                            'max_day_changed' => $maxDayChanged,
                            'new_lots' => $currentLots,
                            'new_size' => $currentSize,
                            'new_product_name' => $currentProductName,
                            'new_product_cd' => $currentProductCd,
                            'old_max_day' => $snapshotMaxDay,
                            'new_max_day' => $currentMaxDay,
                        ];
                    }
                }

                return $changed;
            });
        }

        return response()->json([
            'ver' => $this->tnVersion(), // resolves from current DB connection
            'data' => $items,
            'price_changed_products' => $priceChangedProducts,
        ]);
    }

    /**
     * Mark some notifications as read for the current user.
     */
    public function markRead(Request $r)
    {
        $userId = optional(current_user())->id;
        if (! $userId) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $validIds = $this->tnMarkRead($r->input('ids', []), $userId);

        return response()->json(['status' => 'ok', 'ids' => $validIds]);
    }

    public function teamsToken(Request $r)
    {
        Log::info($r);
    }

    public function test_teams(Request $r)
    {
        $payload = $this->buildAdaptiveCardPayload(
            title: 'TEST',
            lines: $this->lines ?? '',
            facts: $facts ?? [],
            actions: $this->actions ?? [],
            type: 'message',
            uuid: $r->teams_guid,
            channel_id: $r->teams_channel_id,
        );

        // --- Send to Teams ---
        $result = $this->teamsNotify(
            $payload,
            [
                'timeout' => 10,
            ],
            $this->email ?? '',
            $this->uuid ?? '',
            current_tenant(),
        );

        return $result;
    }

    public function test_zooms(Request $r)
    {
        $zooms_webhook_url = $r->zooms_webhook_url;
        $zooms_token_code = $r->zooms_token_code;
        $zooms_token_code = $this->encryptPayload($zooms_token_code);
        $res = $this->zoomNotify(
            format: 'fields',
            title: 'お店みーるfor発注',
            message: 'テスト',
            fields: [
                ['key' => '注文番号', 'value' => '#A-10293'],
                ['key' => '金額', 'value' => '¥24,800'],
                'PDFダウンロード' => 'https://example.com/orders/A-10293.pdf',
                '注文を見る' => 'https://example.com/orders/A-10293',
                'キャンセル' => 'https://example.com/orders/A-10293/cancel',
            ],
            buttons: [
                ['text' => '注文を見る', 'url' => 'https://example.com/orders/A-10293'],
                ['text' => 'キャンセル', 'url' => 'https://example.com/orders/A-10293/cancel', 'style' => 'danger'],
            ],
            zoomToken: $zooms_token_code ?? null,
            zoomUrl: $zooms_webhook_url ?? null,
            signature: false,
        );

        return $res;
    }
}
