<?php

// app/Models/Tenant/Back/TenantNotification.php

namespace App\Models\Tenant\Back;

use App\Models\System\BaseModel;
use Illuminate\Support\Arr;

class TenantNotification extends BaseModel
{
    protected $fillable = ['user_id', 'type', 'title', 'message', 'meta', 'read_at', 'dedupe_key'];

    protected $casts = [
        'meta' => 'array', // if column is json/jsonb
        // or 'meta' => 'json'  // also ok
    ];

    protected static function booted()
    {
        static::creating(function (self $m) {
            if (! $m->dedupe_key) {
                $m->dedupe_key = self::makeDedupeKey($m->type, $m->title, $m->message, $m->meta, $m->user_id);
            }
        });
    }

    /**
     * Define what "same notification" means
     */
    public static function makeDedupeKey(
        ?string $type,
        ?string $title,
        ?string $message,
        ?array $meta,
        ?int $userId,
    ): string {
        $stableMeta = Arr::only($meta ?? [], ['order_id', 'order_no', 'event', 'status_id']);

        return hash(
            'sha256',
            json_encode(
                [
                    'scope' => $userId ? "user:{$userId}" : 'tenant',
                    'type' => $type,
                    'title' => $title,
                    'message' => $message,
                    'meta' => $stableMeta,
                ],
                JSON_UNESCAPED_UNICODE,
            ),
        );
    }
}
