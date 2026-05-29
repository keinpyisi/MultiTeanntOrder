<?php

// app/Http/Controllers/Notification/NotificationStreamController.php

namespace App\Http\Controllers\Tenant\Back\Webhook;

use App\Http\Controllers\Controller;
use App\Http\Traits\DBTraits;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\TenantNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\StreamedResponse;

class NotificationStreamController extends Controller
{
    use DBTraits;
    use UtalityTraits;

    public function stream(Request $r): StreamedResponse
    {
        $uid = current_user()->id; // SetApiTenantFromPath should auth user/session/token
        $lastId = (int) ($r->header('Last-Event-ID') ?? 0);

        // Figure out per-tenant cache key (schema for pgsql or database for mysql)
        $activeConn = app('db')->getDefaultConnection();
        $tenantDb =
          config("database.connections.{$activeConn}.schema") ?? config("database.connections.{$activeConn}.database");
        $verKey = "notif:ver:{$tenantDb}";
        $clientVer = (int) $r->query('ver', Cache::get($verKey, 0));

        return response()->stream(function () use ($uid, $lastId, $verKey, $clientVer) {
            @ini_set('zlib.output_compression', '0');
            @ini_set('output_buffering', 'off');
            @ini_set('implicit_flush', '1');
            ignore_user_abort(true);
            set_time_limit(0);

            header('Content-Type: text/event-stream');
            header('Cache-Control: no-cache');
            header('X-Accel-Buffering: no');

            $cursor = $lastId;
            $seenVer = $clientVer;

            while (! connection_aborted()) {
                $currentVer = (int) Cache::get($verKey, 0);

                if ($currentVer !== $seenVer) {
                    $rows = TenantNotification::query()
                        ->where(function ($q) use ($uid) {
                            $q->whereNull('user_id'); // tenant-wide
                            if ($uid) {
                                $q->orWhere('user_id', $uid);
                            } // user-specific
                        })
                        ->when($cursor > 0, fn ($q) => $q->where('id', '>', $cursor))
                        ->orderBy('id')
                        ->limit(100)
                        ->get();

                    foreach ($rows as $n) {
                        $payload = [
                            'id' => $n->id,
                            'type' => $n->type,
                            'title' => $n->title,
                            'message' => $n->message,
                            'meta' => $n->meta,
                            'created_at' => $n->created_at?->toIso8601String(),
                        ];
                        echo "id: {$n->id}\n";
                        echo "event: TenantNotificationCreated\n";
                        echo 'data: '.json_encode($payload, JSON_UNESCAPED_UNICODE)."\n\n";
                        @ob_flush();
                        flush();
                        $cursor = $n->id;
                    }

                    $seenVer = $currentVer;
                } else {
                    echo "event: ping\ndata: {}\n\n";
                    @ob_flush();
                    flush();
                }

                sleep(5);
            }
        });
    }
}
